# Mage_PracticeGraphql - GraphQL API Guide

## Learning Path

Follow these steps in order for the best learning experience:

| Step | Topic                  | Level        | Section  |
|------|------------------------|-------------|----------|
| 1    | Endpoint & Headers     | Beginner    | Setup    |
| 2    | Enums                  | Beginner    | Schema   |
| 3    | Simple Query (getFaq)  | Beginner    | Query    |
| 4    | List Query (getFaqList)| Beginner    | Query    |
| 5    | Mutations (Create/Update/Delete) | Beginner | Mutation |
| 6    | Aliases                | Intermediate | Query   |
| 7    | Fragments              | Intermediate | Query   |
| 8    | Inline Fragments       | Intermediate | Query   |
| 9    | Variables              | Intermediate | Query   |
| 10   | Search/Keyword Query   | Intermediate | Query  |
| 11   | Extending Core Schema (StoreConfig) | Intermediate | Schema |
| 12   | Structured Error Handling (user_errors) | Intermediate | Mutation |
| 13   | Directives (@include/@skip) | Advanced | Query |
| 14   | Operation Names        | Advanced    | Query    |
| 15   | Combining Everything   | Advanced    | Query    |

> Start from Step 1 and work your way down. Each step builds on the previous one.

---

# STEP 1: ENDPOINT & HEADERS (Setup)

## Endpoint

```
POST https://your-magento-domain.com/graphql
```

## Headers

| Header         | Value              | Required |
|----------------|--------------------|----------|
| Content-Type   | application/json   | Yes      |
| Store          | default            | No (optional, for multi-store) |

> **Note:** The FAQ queries and mutations in this module do not require customer authentication.
> If you want to restrict mutations to logged-in customers, you would add an `Authorization` header:
> `Authorization: Bearer <customer_token>`

---

---

# STEP 2: ENUMS (Schema Basics)

## Available Enums

### FaqCategoryEnum
Allowed category values:
```
shipping | returns | payment | account | products | support | loyalty | general | legal | technical
```

### FaqErrorCode
Error codes returned in mutation `user_errors`:
```
VALIDATION_ERROR | NOT_FOUND | EMPTY_FIELD | MAX_LENGTH_EXCEEDED | INVALID_ID | INVALID_SORT_ORDER | SAVE_ERROR | DELETE_ERROR | UNDEFINED
```

### SortEnum (Magento Core)
Sort direction (provided by Magento core, reused in our FaqSortInput):
```
ASC | DESC
```

### Core Filter Types (Magento Core — reused in FaqFilterInput)

| Filter Type | Operators | Purpose |
|---|---|---|
| `FilterEqualTypeInput` | `eq`, `in` | Exact match or match any from list |
| `FilterMatchTypeInput` | `match` | Fuzzy/LIKE search |
| `FilterRangeTypeInput` | `from`, `to` | Range filter (numbers, dates) |

---

# QUERIES (Read Data)

---

## 1. getFaq - Get Single FAQ by ID

Returns a single FAQ item by its ID.

### Request

```
POST /graphql
Content-Type: application/json
```

### GraphQL Query

```graphql
{
  getFaq(id: 1) {
    faq_id
    title
    question
    answer
    category
    sort_order
    is_active
  }
}
```

### cURL Example

```bash
curl -X POST https://your-magento-domain.com/graphql \
  -H "Content-Type: application/json" \
  -d '{
    "query": "{ getFaq(id: 1) { faq_id title question answer category sort_order is_active } }"
  }'
```

### Response

```json
{
  "data": {
    "getFaq": {
      "faq_id": 1,
      "title": "Shipping Policy",
      "question": "What are the shipping options?",
      "answer": "We offer Standard (5-7 days), Express (2-3 days), and Overnight shipping.",
      "category": "shipping",
      "sort_order": 1,
      "is_active": true
    }
  }
}
```

### Error Response (FAQ not found)

```json
{
  "errors": [
    {
      "message": "FAQ with ID \"999\" does not exist.",
      "category": "graphql-no-such-entity"
    }
  ]
}
```

### Error Response (FAQ is inactive)

> **Note:** `getFaq` only returns active FAQs. If a FAQ exists but `is_active = false`, you get this error:

```json
{
  "errors": [
    {
      "message": "FAQ with ID \"5\" is not available.",
      "category": "graphql-no-such-entity"
    }
  ]
}
```

---

## 2. getFaqList - Get FAQ List (with Filters, Pagination, Sorting)

Returns a paginated list of FAQs with optional filters and sorting. Uses Magento core `FilterEqualTypeInput`, `FilterMatchTypeInput`, and `FilterRangeTypeInput` patterns.

### Arguments

| Argument    | Type           | Default | Description              |
|-------------|----------------|---------|--------------------------|
| filter      | FaqFilterInput | (none)  | Filter FAQs by attributes (see filter options below) |
| sort        | FaqSortInput   | (none)  | Sort results by field and direction |
| pageSize    | Int            | 10      | Items per page           |
| currentPage | Int            | 1       | Page number              |

### Filter Options (FaqFilterInput)

| Field      | Filter Type          | Operators | Description |
|------------|---------------------|-----------|-------------|
| faq_id     | FilterEqualTypeInput | eq, in    | Filter by FAQ ID |
| title      | FilterMatchTypeInput | match     | Search in FAQ title (LIKE) |
| question   | FilterMatchTypeInput | match     | Search in FAQ question (LIKE) |
| answer     | FilterMatchTypeInput | match     | Search in FAQ answer (LIKE) |
| category   | FilterEqualTypeInput | eq, in    | Filter by category (exact match or list) |
| is_active  | FilterEqualTypeInput | eq        | Filter by active status (1=active, 0=inactive). Default: active only |
| sort_order | FilterRangeTypeInput | from, to  | Filter by sort order range |

### Sort Options (FaqSortInput)

| Field      | Type     | Description |
|------------|----------|-------------|
| faq_id     | SortEnum | Sort by FAQ ID (ASC/DESC) |
| title      | SortEnum | Sort by title |
| category   | SortEnum | Sort by category |
| sort_order | SortEnum | Sort by display order |
| is_active  | SortEnum | Sort by active status |

### Example 1: Get All FAQs (Default — active only)

```graphql
{
  getFaqList {
    items {
      faq_id
      title
      question
      answer
      category
      sort_order
      is_active
    }
    total_count
    page_info {
      page_size
      current_page
      total_pages
    }
  }
}
```

### Example 2: Filter by Category (eq — exact match)

```graphql
{
  getFaqList(filter: { category: { eq: "shipping" } }) {
    items {
      faq_id
      title
      question
      answer
    }
    total_count
  }
}
```

### Example 3: Filter by Multiple Categories (in — match any)

```graphql
{
  getFaqList(filter: { category: { in: ["shipping", "payment", "returns"] } }) {
    items {
      faq_id
      title
      category
    }
    total_count
  }
}
```

### Example 4: Search Title by Keyword (match — LIKE search)

```graphql
{
  getFaqList(filter: { title: { match: "shipping" } }) {
    items {
      faq_id
      title
      question
      answer
    }
    total_count
  }
}
```

### Example 5: Search in Question and Answer

```graphql
{
  getFaqList(filter: { question: { match: "how" } }) {
    items {
      faq_id
      title
      question
    }
    total_count
  }
}
```

### Example 6: Filter by Sort Order Range (from/to)

```graphql
{
  getFaqList(filter: { sort_order: { from: "1", to: "10" } }) {
    items {
      faq_id
      title
      sort_order
    }
    total_count
  }
}
```

### Example 7: Get Inactive FAQs

By default, `getFaqList` returns **only active FAQs**. To get inactive FAQs:

```graphql
{
  getFaqList(filter: { is_active: { eq: "0" } }) {
    items {
      faq_id
      title
      is_active
    }
    total_count
  }
}
```

### Example 8: Sort by Title Descending

```graphql
{
  getFaqList(sort: { title: DESC }, pageSize: 5) {
    items {
      faq_id
      title
      category
    }
    total_count
  }
}
```

### Example 9: Multiple Sorts (Title ASC, then Sort Order ASC)

```graphql
{
  getFaqList(sort: { category: ASC, sort_order: ASC }) {
    items {
      faq_id
      title
      category
      sort_order
    }
    total_count
  }
}
```

### Example 10: Combined — Filter + Sort + Pagination

```graphql
{
  getFaqList(
    filter: {
      category: { in: ["shipping", "payment"] }
      title: { match: "free" }
    }
    sort: { sort_order: ASC }
    pageSize: 5
    currentPage: 1
  ) {
    items {
      faq_id
      title
      question
      answer
      category
    }
    total_count
    page_info {
      page_size
      current_page
      total_pages
    }
  }
}
```

### Example 11: Get FAQ by Specific ID

```graphql
{
  getFaqList(filter: { faq_id: { eq: "5" } }) {
    items {
      faq_id
      title
      question
      answer
    }
  }
}
```

### Example 12: Get Multiple FAQs by IDs

```graphql
{
  getFaqList(filter: { faq_id: { in: ["1", "5", "10", "25"] } }) {
    items {
      faq_id
      title
      category
    }
    total_count
  }
}
```

### cURL Example

```bash
curl -X POST https://your-magento-domain.com/graphql \
  -H "Content-Type: application/json" \
  -d '{
    "query": "{ getFaqList(filter: { category: { eq: \"shipping\" } }, sort: { sort_order: ASC }, pageSize: 5) { items { faq_id title question answer } total_count page_info { page_size current_page total_pages } } }"
  }'
```

### Response

```json
{
  "data": {
    "getFaqList": {
      "items": [
        {
          "faq_id": 1,
          "title": "Shipping Policy",
          "question": "What are the shipping options?",
          "answer": "We offer Standard (5-7 days), Express (2-3 days), and Overnight shipping."
        },
        {
          "faq_id": 2,
          "title": "Free Shipping",
          "question": "Do you offer free shipping?",
          "answer": "Yes, free shipping is available on orders over $50."
        }
      ],
      "total_count": 5,
      "page_info": {
        "page_size": 5,
        "current_page": 1,
        "total_pages": 1
      }
    }
  }
}
```

---

# MUTATIONS (Create / Update / Delete Data)

---

## 3. createFaq - Create a New FAQ

> **Note:** All mutations use structured error handling with `user_errors` array. Always check `user_errors` in the response — if it's empty, the operation succeeded. See [Step 12: Structured Error Handling](#step-12-structured-error-handling-user_errors) for details.

### Required Fields

| Field    | Type             | Required |
|----------|------------------|----------|
| title    | String!          | Yes      |
| question | String!          | Yes      |
| answer   | String!          | Yes      |
| category | FaqCategoryEnum! | Yes      |

### Optional Fields

| Field      | Type    | Default |
|------------|---------|---------|
| sort_order | Int     | 0       |
| is_active  | Boolean | true    |

### Example 1: Create with Required Fields Only

```graphql
mutation {
  createFaq(input: {
    title: "Bulk Orders"
    question: "Do you accept bulk orders?"
    answer: "Yes, we offer special pricing for orders of 100+ units. Contact sales@example.com."
    category: general
  }) {
    faq {
      faq_id
      title
      question
      answer
      category
      sort_order
      is_active
    }
    user_errors {
      message
      code
      field
    }
  }
}
```

### Example 2: Create with All Fields

```graphql
mutation {
  createFaq(input: {
    title: "Same Day Delivery"
    question: "Is same day delivery available?"
    answer: "Same day delivery is available in select metro areas for orders placed before 12 PM."
    category: shipping
    sort_order: 6
    is_active: true
  }) {
    faq {
      faq_id
      title
      category
      sort_order
      is_active
    }
    user_errors {
      message
      code
      field
    }
  }
}
```

### cURL Example

```bash
curl -X POST https://your-magento-domain.com/graphql \
  -H "Content-Type: application/json" \
  -d '{
    "query": "mutation { createFaq(input: { title: \"Bulk Orders\", question: \"Do you accept bulk orders?\", answer: \"Yes, contact sales.\", category: general }) { faq { faq_id title } user_errors { message code field } } }"
  }'
```

### Success Response

```json
{
  "data": {
    "createFaq": {
      "faq": {
        "faq_id": 51,
        "title": "Bulk Orders",
        "question": "Do you accept bulk orders?",
        "answer": "Yes, we offer special pricing for orders of 100+ units. Contact sales@example.com.",
        "category": "general",
        "sort_order": 0,
        "is_active": true
      },
      "user_errors": []
    }
  }
}
```

### Validation Error Response (Multiple Errors at Once)

```graphql
mutation {
  createFaq(input: {
    title: "   "
    question: ""
    answer: "Some answer"
    category: general
  }) {
    faq { faq_id }
    user_errors { message code field }
  }
}
```

```json
{
  "data": {
    "createFaq": {
      "faq": null,
      "user_errors": [
        {
          "message": "FAQ \"title\" is required and cannot be empty or whitespace.",
          "code": "EMPTY_FIELD",
          "field": "title"
        },
        {
          "message": "FAQ \"question\" is required and cannot be empty or whitespace.",
          "code": "EMPTY_FIELD",
          "field": "question"
        }
      ]
    }
  }
}
```

### Validation Error (Invalid Category)

```graphql
mutation {
  createFaq(input: {
    title: "Test"
    question: "Test?"
    answer: "Test answer"
    category: invalid_category
  }) {
    faq { faq_id }
    user_errors { message code field }
  }
}
```

GraphQL will automatically reject this because `invalid_category` is not a valid `FaqCategoryEnum` value.

---

## 4. updateFaq - Update an Existing FAQ

All input fields are optional. Only the fields you provide will be updated (partial update).

### Example 1: Update Title and Answer

```graphql
mutation {
  updateFaq(
    id: 1
    input: {
      title: "Updated Shipping Policy"
      answer: "We now offer Standard (5-7 days), Express (2-3 days), Overnight, and Same Day shipping."
    }
  ) {
    faq {
      faq_id
      title
      question
      answer
      category
      sort_order
      is_active
    }
    user_errors {
      message
      code
      field
    }
  }
}
```

### Example 2: Deactivate a FAQ

```graphql
mutation {
  updateFaq(
    id: 5
    input: {
      is_active: false
    }
  ) {
    faq {
      faq_id
      title
      is_active
    }
    user_errors {
      message
      code
      field
    }
  }
}
```

### Example 3: Change Category and Sort Order

```graphql
mutation {
  updateFaq(
    id: 10
    input: {
      category: support
      sort_order: 99
    }
  ) {
    faq {
      faq_id
      title
      category
      sort_order
    }
    user_errors {
      message
      code
      field
    }
  }
}
```

### cURL Example

```bash
curl -X POST https://your-magento-domain.com/graphql \
  -H "Content-Type: application/json" \
  -d '{
    "query": "mutation { updateFaq(id: 1, input: { title: \"Updated Title\" }) { faq { faq_id title } user_errors { message code field } } }"
  }'
```

### Success Response

```json
{
  "data": {
    "updateFaq": {
      "faq": {
        "faq_id": 1,
        "title": "Updated Shipping Policy",
        "question": "What are the shipping options?",
        "answer": "We now offer Standard (5-7 days), Express (2-3 days), Overnight, and Same Day shipping.",
        "category": "shipping",
        "sort_order": 1,
        "is_active": true
      },
      "user_errors": []
    }
  }
}
```

### Error Response (FAQ Not Found)

```json
{
  "data": {
    "updateFaq": {
      "faq": null,
      "user_errors": [
        {
          "message": "FAQ with ID \"999\" does not exist.",
          "code": "NOT_FOUND",
          "field": "id"
        }
      ]
    }
  }
}
```

---

## 5. deleteFaq - Delete a FAQ by ID

### Example

```graphql
mutation {
  deleteFaq(id: 51) {
    success
    user_errors {
      message
      code
      field
    }
  }
}
```

### cURL Example

```bash
curl -X POST https://your-magento-domain.com/graphql \
  -H "Content-Type: application/json" \
  -d '{
    "query": "mutation { deleteFaq(id: 51) { success user_errors { message code field } } }"
  }'
```

### Success Response

```json
{
  "data": {
    "deleteFaq": {
      "success": true,
      "user_errors": []
    }
  }
}
```

### Error Response (FAQ Not Found)

```json
{
  "data": {
    "deleteFaq": {
      "success": false,
      "user_errors": [
        {
          "message": "FAQ with ID \"999\" does not exist.",
          "code": "NOT_FOUND",
          "field": "id"
        }
      ]
    }
  }
}
```

---

# TESTING WITH POSTMAN

## Setup

1. Open Postman
2. Create a new request
3. Set method to **POST**
4. Set URL to `https://your-magento-domain.com/graphql`
5. Go to **Headers** tab and add:
   - `Content-Type`: `application/json`
6. Go to **Body** tab:
   - Select **raw**
   - Select **JSON** from dropdown
7. Paste request body like:

```json
{
  "query": "{ getFaq(id: 1) { faq_id title question answer category } }"
}
```

For mutations:

```json
{
  "query": "mutation { createFaq(input: { title: \"New FAQ\", question: \"How?\", answer: \"Like this.\", category: general }) { faq { faq_id title } user_errors { message code field } } }"
}
```

---

# STEP 10: CUSTOM FILTER INPUT TYPES (Magento Core Pattern)

---

## What are Custom Filter Input Types?

Magento core defines reusable filter types in `vendor/magento/module-graph-ql/etc/schema.graphqls` that all modules can use:

| Filter Type | Operators | Purpose |
|---|---|---|
| `FilterEqualTypeInput` | `eq`, `in` | Exact match or match any from list |
| `FilterMatchTypeInput` | `match` | Fuzzy/LIKE search |
| `FilterRangeTypeInput` | `from`, `to` | Range filter (numbers, dates) |

Our FAQ module uses all three in `FaqFilterInput`:

```graphql
# How Magento core defines them (already available, no need to define)
input FilterEqualTypeInput { eq: String, in: [String] }
input FilterMatchTypeInput { match: String }
input FilterRangeTypeInput { from: String, to: String }

# Our module uses them in FaqFilterInput
input FaqFilterInput {
    faq_id: FilterEqualTypeInput      # { eq: "1" } or { in: ["1","2"] }
    title: FilterMatchTypeInput       # { match: "shipping" }
    question: FilterMatchTypeInput    # { match: "how" }
    answer: FilterMatchTypeInput      # { match: "return" }
    category: FilterEqualTypeInput    # { eq: "shipping" } or { in: ["shipping","payment"] }
    is_active: FilterEqualTypeInput   # { eq: "1" } or { eq: "0" }
    sort_order: FilterRangeTypeInput  # { from: "1", to: "10" }
}
```

## Filter Examples

### eq — Exact Match
```graphql
{ getFaqList(filter: { category: { eq: "shipping" } }) { items { title } total_count } }
```

### in — Match Any from List
```graphql
{ getFaqList(filter: { category: { in: ["shipping", "payment", "returns"] } }) { items { title category } total_count } }
```

### match — LIKE Search (fuzzy)
```graphql
{ getFaqList(filter: { title: { match: "shipping" } }) { items { title } total_count } }
```

### from/to — Range Filter
```graphql
{ getFaqList(filter: { sort_order: { from: "1", to: "10" } }) { items { title sort_order } total_count } }
```

### Combined Filters (AND logic)
```graphql
{
  getFaqList(
    filter: {
      category: { in: ["shipping", "payment"] }
      title: { match: "free" }
      is_active: { eq: "1" }
    }
    sort: { sort_order: ASC }
    pageSize: 5
  ) {
    items { faq_id title category }
    total_count
  }
}
```

## Sort Examples (FaqSortInput)

Uses Magento core `SortEnum` (ASC/DESC):

```graphql
# Sort by single field
{ getFaqList(sort: { title: ASC }) { items { title } } }

# Sort by multiple fields
{ getFaqList(sort: { category: ASC, sort_order: ASC }) { items { title category sort_order } } }
```

## Comparison: Old vs New Pattern

| Feature | Old Pattern | New Pattern (Magento Core) |
|---|---|---|
| Category filter | `category: shipping` | `filter: { category: { eq: "shipping" } }` |
| Multiple categories | Not supported | `filter: { category: { in: ["shipping","payment"] } }` |
| Search | `search: "keyword"` | `filter: { title: { match: "keyword" } }` |
| Search in question | Not supported | `filter: { question: { match: "keyword" } }` |
| Search in answer | Not supported | `filter: { answer: { match: "keyword" } }` |
| Active filter | `is_active: true` | `filter: { is_active: { eq: "1" } }` |
| Sort | `sortField: title, sortOrder: DESC` | `sort: { title: DESC }` |
| Multiple sorts | Not supported | `sort: { category: ASC, sort_order: ASC }` |
| Range filter | Not supported | `filter: { sort_order: { from: "1", to: "10" } }` |
| Filter by ID | Not supported | `filter: { faq_id: { eq: "5" } }` |
| Filter by multiple IDs | Not supported | `filter: { faq_id: { in: ["1","5","10"] } }` |

---

# STEP 11: EXTENDING MAGENTO CORE SCHEMA (StoreConfig)

---

## What is Schema Extension?

One of GraphQL's most powerful features in Magento 2 is the ability to **add custom fields to existing core types** without modifying core files. This is done by simply re-declaring the type in your module's `schema.graphqls`.

## How It Works

Magento's core already defines `StoreConfig` type. In our module, we add new fields to it:

```graphql
# In our etc/schema.graphqls
type StoreConfig {
    faq_enabled: Boolean
        @resolver(class: "Mage\\PracticeGraphql\\Model\\Resolver\\StoreConfig\\FaqEnabled")
        @doc(description: "Indicates whether the FAQ feature is enabled")
    faq_page_title: String
        @resolver(class: "Mage\\PracticeGraphql\\Model\\Resolver\\StoreConfig\\FaqPageTitle")
        @doc(description: "The FAQ page title configured in admin")
}
```

This does NOT override StoreConfig — it **extends** it with two new fields.

## Admin Configuration

These values are configurable from:
**Stores > Configuration > Mage Extensions > FAQ Configuration**

| Config Path             | Field          | Default Value                |
|-------------------------|----------------|------------------------------|
| `faq/general/enabled`   | Enable FAQ     | No (disabled)                |
| `faq/general/page_title`| FAQ Page Title | Frequently Asked Questions   |

## Query Example

```graphql
{
  storeConfig {
    faq_enabled
    faq_page_title
  }
}
```

### Response (when FAQ is enabled)

```json
{
  "data": {
    "storeConfig": {
      "faq_enabled": true,
      "faq_page_title": "Frequently Asked Questions"
    }
  }
}
```

### Response (when FAQ is disabled)

```json
{
  "data": {
    "storeConfig": {
      "faq_enabled": false,
      "faq_page_title": "Frequently Asked Questions"
    }
  }
}
```

## Combine with Other StoreConfig Fields

Since we extended the existing type, our fields appear alongside Magento's built-in fields:

```graphql
{
  storeConfig {
    store_name
    base_currency_code
    locale
    faq_enabled
    faq_page_title
  }
}
```

## Key Learning Points

| Concept | How We Used It |
|---|---|
| **Extending core type** | Re-declared `type StoreConfig` in our schema.graphqls |
| **Custom resolver** | Each new field has its own resolver that reads from `ScopeConfig` |
| **System config (system.xml)** | Admin UI to manage the values |
| **Default config (config.xml)** | Default values when nothing is set in admin |
| **ACL (acl.xml)** | Permission control for the config section |

> **This is the Magento way** to extend any existing GraphQL type — CmsPage, ProductInterface, Cart, Customer, StoreConfig, etc.

### cURL Example

```bash
curl -X POST https://your-magento-domain.com/graphql \
  -H "Content-Type: application/json" \
  -d '{
    "query": "{ storeConfig { store_name faq_enabled faq_page_title } }"
  }'
```

---

# STEP 12: STRUCTURED ERROR HANDLING (user_errors)

---

## What is Structured Error Handling?

Instead of throwing exceptions (which return top-level `errors` array), mutations return a `user_errors` array inside the `data` response. This follows the same pattern used by Magento core modules like **Wishlist** and **Cart**.

## Why is This Better?

| Old Pattern (exceptions) | New Pattern (user_errors) |
|---|---|
| Throws on first error, stops | Returns **all errors at once** |
| `{ "errors": [{ "message": "..." }] }` | `{ "data": { "createFaq": { "user_errors": [...] } } }` |
| No error code | Structured `code` from `FaqErrorCode` enum |
| No field reference | `field` tells exactly which field failed |
| Frontend must parse error strings | Frontend can switch on error `code` |

## Available Error Codes (FaqErrorCode)

| Code | When It Occurs |
|---|---|
| `EMPTY_FIELD` | Required field is empty or whitespace-only |
| `MAX_LENGTH_EXCEEDED` | Field exceeds max length (title: 255, question: 1000, answer: 5000) |
| `NOT_FOUND` | FAQ with given ID does not exist |
| `INVALID_ID` | ID is zero or negative |
| `INVALID_SORT_ORDER` | sort_order is a negative number |
| `SAVE_ERROR` | Database save failed |
| `DELETE_ERROR` | Database delete failed |
| `VALIDATION_ERROR` | General validation failure |
| `UNDEFINED` | Unknown error |

## Error Response Structure

```graphql
type FaqUserInputError {
    message: String!    # Human-readable error message
    code: FaqErrorCode! # Machine-readable error code (from enum)
    field: String       # Which field caused the error (null for general errors)
}
```

## How to Check for Errors in Frontend

```javascript
const response = await graphqlClient.mutate({ mutation: CREATE_FAQ, variables: { input } });

const { faq, user_errors } = response.data.createFaq;

if (user_errors.length > 0) {
    // Handle errors
    user_errors.forEach(error => {
        switch (error.code) {
            case 'EMPTY_FIELD':
                showFieldError(error.field, error.message);
                break;
            case 'MAX_LENGTH_EXCEEDED':
                showFieldError(error.field, error.message);
                break;
            case 'NOT_FOUND':
                showNotification('FAQ not found');
                break;
            default:
                showNotification(error.message);
        }
    });
} else {
    // Success — use faq data
    showNotification('FAQ created: ' + faq.title);
}
```

## Example: Multiple Validation Errors in One Response

```graphql
mutation {
  createFaq(input: {
    title: "   "
    question: ""
    answer: "x"
    category: shipping
    sort_order: -5
  }) {
    faq { faq_id title }
    user_errors { message code field }
  }
}
```

Response returns **all 3 errors at once** (not just the first one):

```json
{
  "data": {
    "createFaq": {
      "faq": null,
      "user_errors": [
        {
          "message": "FAQ \"title\" is required and cannot be empty or whitespace.",
          "code": "EMPTY_FIELD",
          "field": "title"
        },
        {
          "message": "FAQ \"question\" is required and cannot be empty or whitespace.",
          "code": "EMPTY_FIELD",
          "field": "question"
        },
        {
          "message": "FAQ \"sort_order\" must be a non-negative number.",
          "code": "INVALID_SORT_ORDER",
          "field": "sort_order"
        }
      ]
    }
  }
}
```

## Magento Core Comparison

Our pattern follows the same approach used in Magento core:

```graphql
# Magento Wishlist (core) — same pattern we follow
type AddProductsToWishlistOutput {
    wishlist: Wishlist!
    user_errors: [WishListUserInputError!]!
}

# Our FAQ module — same pattern
type CreateFaqOutput {
    faq: Faq
    user_errors: [FaqUserInputError!]!
}
```

---

# STEP 13-15: ADVANCED GRAPHQL CONCEPTS

---

# ADVANCED GRAPHQL CONCEPTS

---

## 6. Aliases - Query Same Field Multiple Times

Aliases let you rename the result of a field. This is useful when you want to call the **same query multiple times** with different arguments in a single request.

### Example 1: Get FAQs from Two Categories at Once

```graphql
{
  shippingFaqs: getFaqList(filter: { category: { eq: "shipping" } }) {
    items {
      faq_id
      title
      question
    }
    total_count
  }
  paymentFaqs: getFaqList(filter: { category: { eq: "payment" } }) {
    items {
      faq_id
      title
      question
    }
    total_count
  }
}
```

### Response

```json
{
  "data": {
    "shippingFaqs": {
      "items": [
        { "faq_id": 1, "title": "Shipping Policy", "question": "What are the shipping options?" }
      ],
      "total_count": 5
    },
    "paymentFaqs": {
      "items": [
        { "faq_id": 11, "title": "Payment Methods", "question": "What payment methods do you accept?" }
      ],
      "total_count": 5
    }
  }
}
```

> **Without aliases this would fail** because you'd have two `getFaqList` keys in the response — aliases solve that conflict.

### Example 2: Get Two FAQs by ID

```graphql
{
  firstFaq: getFaq(id: 1) {
    faq_id
    title
    answer
  }
  lastFaq: getFaq(id: 50) {
    faq_id
    title
    answer
  }
}
```

---

## 7. Fragments - Reusable Field Sets

Fragments let you define a **reusable set of fields** that you can include in multiple queries. This avoids repeating the same fields again and again.

### Syntax

```graphql
fragment FragmentName on TypeName {
  field1
  field2
  field3
}
```

### Example 1: Using Fragment with Aliases

**Without fragment (repetitive):**
```graphql
{
  shippingFaqs: getFaqList(filter: { category: { eq: "shipping" } }) {
    items {
      faq_id
      title
      question
      answer
      category
      is_active
    }
    total_count
  }
  paymentFaqs: getFaqList(filter: { category: { eq: "payment" } }) {
    items {
      faq_id
      title
      question
      answer
      category
      is_active
    }
    total_count
  }
}
```

**With fragment (clean and reusable):**
```graphql
{
  shippingFaqs: getFaqList(filter: { category: { eq: "shipping" } }) {
    items {
      ...FaqFields
    }
    total_count
  }
  paymentFaqs: getFaqList(filter: { category: { eq: "payment" } }) {
    items {
      ...FaqFields
    }
    total_count
  }
}

fragment FaqFields on Faq {
  faq_id
  title
  question
  answer
  category
  is_active
}
```

> Both queries produce the **exact same result**, but the fragment version is cleaner and easier to maintain.

### Example 2: Multiple Fragments

You can define multiple fragments for different use cases:

```graphql
{
  basicInfo: getFaq(id: 1) {
    ...FaqBasic
  }
  fullInfo: getFaq(id: 2) {
    ...FaqBasic
    ...FaqMeta
  }
}

fragment FaqBasic on Faq {
  faq_id
  title
  question
}

fragment FaqMeta on Faq {
  answer
  category
  sort_order
  is_active
}
```

### Response

```json
{
  "data": {
    "basicInfo": {
      "faq_id": 1,
      "title": "Shipping Policy",
      "question": "What are the shipping options?"
    },
    "fullInfo": {
      "faq_id": 2,
      "title": "Free Shipping",
      "question": "Do you offer free shipping?",
      "answer": "Yes, free shipping is available on orders over $50.",
      "category": "shipping",
      "sort_order": 2,
      "is_active": true
    }
  }
}
```

---

## 8. Inline Fragments

Inline fragments are used when you're working with **interfaces or union types** and need to request fields specific to a particular type. They use the `... on TypeName` syntax directly in the query without defining a separate fragment.

### Syntax

```graphql
{
  someQuery {
    commonField
    ... on SpecificType {
      specificField
    }
  }
}
```

### Magento Example: Product Types

In Magento, `products` returns different product types (Simple, Configurable, etc.) through `ProductInterface`. You use inline fragments to get type-specific fields:

```graphql
{
  products(search: "shirt") {
    items {
      name
      sku
      price_range {
        minimum_price {
          final_price {
            value
            currency
          }
        }
      }
      ... on ConfigurableProduct {
        configurable_options {
          label
          values {
            label
            value_index
          }
        }
      }
      ... on BundleProduct {
        items {
          title
          options {
            label
            quantity
          }
        }
      }
    }
  }
}
```

> **When to use:** Inline fragments are essential when a query can return multiple types and you need type-specific fields. For our FAQ module (single type), they're not needed, but they're critical when working with Magento's product GraphQL.

### Inline Fragment vs Named Fragment

```graphql
# Named Fragment (reusable, defined separately)
fragment FaqFields on Faq {
  faq_id
  title
}

# Inline Fragment (defined directly in the query)
{
  getFaq(id: 1) {
    ... on Faq {
      faq_id
      title
    }
  }
}
```

Both work, but named fragments are better when you reuse the same fields in multiple places.

---

## 9. Variables - Dynamic Values in Queries

Instead of hardcoding values in your queries, you can use **variables**. This is the recommended approach for production applications.

### Syntax

```graphql
query QueryName($variableName: Type!) {
  someQuery(argument: $variableName) {
    field
  }
}
```

Variables are passed separately as a JSON object.

### Example 1: Get FAQ by Variable ID

**Query:**
```graphql
query GetFaqById($faqId: Int!) {
  getFaq(id: $faqId) {
    faq_id
    title
    question
    answer
    category
  }
}
```

**Variables (passed as separate JSON):**
```json
{
  "faqId": 1
}
```

### Example 2: Get FAQ List with Variable Filters

**Query:**
```graphql
query GetFilteredFaqs(
  $cat: FaqCategoryEnum
  $active: Boolean
  $size: Int = 10
  $page: Int = 1
) {
  getFaqList(
    category: $cat
    is_active: $active
    pageSize: $size
    currentPage: $page
  ) {
    items {
      faq_id
      title
      question
      category
    }
    total_count
    page_info {
      page_size
      current_page
      total_pages
    }
  }
}
```

**Variables:**
```json
{
  "cat": "shipping",
  "active": true,
  "size": 5,
  "page": 1
}
```

### Example 3: Create FAQ with Variables

**Query:**
```graphql
mutation CreateNewFaq($input: CreateFaqInput!) {
  createFaq(input: $input) {
    faq {
      faq_id
      title
      category
    }
    message
  }
}
```

**Variables:**
```json
{
  "input": {
    "title": "Weekend Support",
    "question": "Do you offer weekend support?",
    "answer": "Yes, limited support is available on weekends via email.",
    "category": "support",
    "sort_order": 31,
    "is_active": true
  }
}
```

### cURL with Variables

```bash
curl -X POST https://your-magento-domain.com/graphql \
  -H "Content-Type: application/json" \
  -d '{
    "query": "query GetFaqById($faqId: Int!) { getFaq(id: $faqId) { faq_id title question answer } }",
    "variables": { "faqId": 1 }
  }'
```

### Postman with Variables

In Postman, send this JSON body:
```json
{
  "query": "query GetFaqById($faqId: Int!) { getFaq(id: $faqId) { faq_id title question answer } }",
  "variables": {
    "faqId": 1
  }
}
```

> **Why use variables?**
> - Cleaner, more readable queries
> - Easy to change values without modifying the query
> - Required for production frontend apps (React, Vue, etc.)
> - Prevents GraphQL injection

---

## 10. Directives - Conditional Fields

Directives let you **conditionally include or skip fields** in your query. GraphQL has two built-in directives:

| Directive    | Syntax                        | Meaning                              |
|-------------|-------------------------------|--------------------------------------|
| `@include`  | `@include(if: $variable)`      | Include this field **only if** true  |
| `@skip`     | `@skip(if: $variable)`         | Skip this field **if** true          |

### Example 1: @include - Show Answer Only When Needed

**Query:**
```graphql
query GetFaq($faqId: Int!, $showAnswer: Boolean!) {
  getFaq(id: $faqId) {
    faq_id
    title
    question
    answer @include(if: $showAnswer)
    category
  }
}
```

**Variables (with answer):**
```json
{
  "faqId": 1,
  "showAnswer": true
}
```

**Response:**
```json
{
  "data": {
    "getFaq": {
      "faq_id": 1,
      "title": "Shipping Policy",
      "question": "What are the shipping options?",
      "answer": "We offer Standard (5-7 days), Express (2-3 days), and Overnight shipping.",
      "category": "shipping"
    }
  }
}
```

**Variables (without answer):**
```json
{
  "faqId": 1,
  "showAnswer": false
}
```

**Response:**
```json
{
  "data": {
    "getFaq": {
      "faq_id": 1,
      "title": "Shipping Policy",
      "question": "What are the shipping options?",
      "category": "shipping"
    }
  }
}
```

> Notice: the `answer` field is completely absent from the response when `showAnswer` is `false`.

### Example 2: @skip - Hide Metadata

```graphql
query GetFaqList($hideMeta: Boolean!) {
  getFaqList(filter: { category: { eq: "shipping" } }) {
    items {
      faq_id
      title
      question
      answer
      sort_order @skip(if: $hideMeta)
      is_active @skip(if: $hideMeta)
      category @skip(if: $hideMeta)
    }
    total_count
  }
}
```

**Variables:**
```json
{
  "hideMeta": true
}
```

This returns only `faq_id`, `title`, `question`, `answer` — skipping `sort_order`, `is_active`, and `category`.

### Example 3: Combine @include and @skip

```graphql
query GetFaq($id: Int!, $showAnswer: Boolean!, $hideCategory: Boolean!) {
  getFaq(id: $id) {
    faq_id
    title
    question
    answer @include(if: $showAnswer)
    category @skip(if: $hideCategory)
    sort_order
    is_active
  }
}
```

**Variables:**
```json
{
  "id": 1,
  "showAnswer": true,
  "hideCategory": true
}
```

> **Use case:** Directives are very useful in frontend apps where you toggle field visibility based on user actions (e.g., show/hide answer on click, compact vs detailed view).

---

## 11. Operation Names

Operation names make your queries identifiable and easier to debug. They are **optional but recommended**.

### Syntax

```graphql
query OperationName {
  ...
}

mutation OperationName {
  ...
}
```

### Example: Named vs Unnamed

**Unnamed (works but hard to debug):**
```graphql
{
  getFaq(id: 1) {
    title
  }
}
```

**Named (recommended):**
```graphql
query GetShippingFaq {
  getFaq(id: 1) {
    title
    question
    answer
  }
}
```

**Named mutation:**
```graphql
mutation CreateSupportFaq {
  createFaq(input: {
    title: "Phone Support"
    question: "Can I call you?"
    answer: "Yes, call 1-800-123-4567."
    category: support
  }) {
    faq {
      faq_id
      title
    }
    message
  }
}
```

> **Why use operation names?**
> - Server logs show which query was called
> - Easier debugging in browser dev tools
> - Required when sending multiple operations in one request
> - GraphQL clients like Apollo use them for caching

---

## 12. Combining Everything Together

Here's a real-world example combining **aliases, fragments, variables, and directives**:

```graphql
query GetFaqDashboard(
  $showAnswers: Boolean!
  $hideMeta: Boolean!
) {
  shippingFaqs: getFaqList(filter: { category: { eq: "shipping" } }, pageSize: 3) {
    items {
      ...FaqCore
      answer @include(if: $showAnswers)
      sort_order @skip(if: $hideMeta)
      is_active @skip(if: $hideMeta)
    }
    total_count
  }
  paymentFaqs: getFaqList(filter: { category: { eq: "payment" } }, pageSize: 3) {
    items {
      ...FaqCore
      answer @include(if: $showAnswers)
      sort_order @skip(if: $hideMeta)
      is_active @skip(if: $hideMeta)
    }
    total_count
  }
  supportFaqs: getFaqList(filter: { category: { eq: "support" } }, pageSize: 3) {
    items {
      ...FaqCore
      answer @include(if: $showAnswers)
    }
    total_count
  }
}

fragment FaqCore on Faq {
  faq_id
  title
  question
  category
}
```

**Variables:**
```json
{
  "showAnswers": false,
  "hideMeta": true
}
```

> This single request fetches FAQs from **3 categories** at once, uses a **fragment** for shared fields, **aliases** to avoid name conflicts, a **variable** for dynamic control, and **directives** to toggle field visibility.

---

# QUICK REFERENCE

| Operation       | Type     | Endpoint   | Auth Required | Notes |
|-----------------|----------|------------|---------------|-------|
| getFaq          | Query    | /graphql   | No            | Returns only active FAQs |
| getFaqList      | Query    | /graphql   | No            | Default: active only. Pass `is_active: false` for inactive |
| createFaq       | Mutation | /graphql   | No            | Validates required fields, max length, whitespace |
| updateFaq       | Mutation | /graphql   | No            | Partial update — only sent fields change |
| deleteFaq       | Mutation | /graphql   | No            | Validates positive ID |
| storeConfig     | Query    | /graphql   | No            | Extended with `faq_enabled` and `faq_page_title` |

## Available Categories (Enum)

`shipping` `returns` `payment` `account` `products` `support` `loyalty` `general` `legal` `technical`

## getFaqList Arguments

| Argument    | Type           | Default | Description              |
|-------------|----------------|---------|--------------------------|
| filter      | FaqFilterInput | (none)  | Filter by attributes (eq, in, match, from/to) |
| sort        | FaqSortInput   | (none)  | Sort by field and direction (ASC/DESC) |
| pageSize    | Int            | 10      | Items per page           |
| currentPage | Int            | 1       | Page number              |

## FaqFilterInput Fields

| Field      | Filter Type          | Operators | Example |
|------------|---------------------|-----------|---------|
| faq_id     | FilterEqualTypeInput | eq, in    | `{ eq: "1" }` or `{ in: ["1","2"] }` |
| title      | FilterMatchTypeInput | match     | `{ match: "shipping" }` |
| question   | FilterMatchTypeInput | match     | `{ match: "how" }` |
| answer     | FilterMatchTypeInput | match     | `{ match: "return" }` |
| category   | FilterEqualTypeInput | eq, in    | `{ eq: "shipping" }` or `{ in: ["shipping","payment"] }` |
| is_active  | FilterEqualTypeInput | eq        | `{ eq: "1" }` for active, `{ eq: "0" }` for inactive |
| sort_order | FilterRangeTypeInput | from, to  | `{ from: "1", to: "10" }` |

## Response Type Summary

| Type              | Fields                                                        |
|-------------------|---------------------------------------------------------------|
| Faq               | faq_id, title, question, answer, category, sort_order, is_active |
| FaqList           | items (Faq[]), total_count, page_info                         |
| FaqPageInfo       | page_size, current_page, total_pages                          |
| CreateFaqOutput   | faq (Faq), user_errors ([FaqUserInputError!]!)                |
| UpdateFaqOutput   | faq (Faq), user_errors ([FaqUserInputError!]!)                |
| DeleteFaqOutput   | success (Boolean), user_errors ([FaqUserInputError!]!)        |
| FaqUserInputError | message (String!), code (FaqErrorCode!), field (String)       |
| StoreConfig       | faq_enabled (Boolean), faq_page_title (String) — extended fields |

## Error Codes (FaqErrorCode)

| Code | Description |
|---|---|
| EMPTY_FIELD | Required field is empty or whitespace |
| MAX_LENGTH_EXCEEDED | Field exceeds max length |
| NOT_FOUND | FAQ with given ID does not exist |
| INVALID_ID | ID is zero or negative |
| INVALID_SORT_ORDER | sort_order is negative |
| SAVE_ERROR | Database save failed |
| DELETE_ERROR | Database delete failed |
| VALIDATION_ERROR | General validation failure |
| UNDEFINED | Unknown error |

## Validation Summary

| Resolver   | Validation | Error Handling |
|------------|------------------------------------------------------|---|
| CreateFaq  | Required fields, trim whitespace, max length (title: 255, question: 1000, answer: 5000), non-negative sort_order | Returns all errors in `user_errors` array |
| UpdateFaq  | Positive ID, FAQ exists, empty string check, max length, non-negative sort_order | Returns all errors in `user_errors` array |
| DeleteFaq  | Positive ID, FAQ exists | Returns error in `user_errors` array |
| GetFaq     | Positive ID, FAQ exists, FAQ must be active | Throws GraphQL exception |
| GetFaqList | pageSize > 0, currentPage > 0, default active filter | Throws GraphQL exception |

## Admin Configuration (StoreConfig)

| Path                    | Field          | Default                      |
|-------------------------|----------------|------------------------------|
| faq/general/enabled     | Enable FAQ     | No (disabled)                |
| faq/general/page_title  | FAQ Page Title | Frequently Asked Questions   |
