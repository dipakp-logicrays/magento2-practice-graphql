# GraphQL Schemas & Types - Complete Learning Guide

All examples use our **Mage_PracticeGraphql FAQ module** so you can relate every concept to real Magento 2 code.

## Learning Order

| #  | Topic                              | Difficulty   |
|----|------------------------------------|-------------|
| 1  | Type System                        | Beginner    |
| 2  | Type Language                      | Beginner    |
| 3  | Object Types and Fields            | Beginner    |
| 4  | Arguments                          | Beginner    |
| 5  | The Query, Mutation & Subscription Types | Beginner |
| 6  | Scalar Types                       | Beginner    |
| 7  | Enum Types                         | Beginner    |
| 8  | Type Modifiers (Non-Null & List)   | Intermediate |
| 9  | Interface Types                    | Intermediate |
| 10 | Union Types                        | Intermediate |
| 11 | Input Object Types                 | Intermediate |
| 12 | Directives                         | Advanced    |
| 13 | Documentation (Descriptions & Comments) | Advanced |

---

# 1. Type System

## What is it?

GraphQL has a **type system** that describes what data is available. Before any query runs, GraphQL checks it against the schema to make sure it's valid.

Think of it like a **restaurant menu** — the menu (schema) tells you what dishes (data) are available. You can only order what's on the menu.

## How it works

```
Client sends a query
       ↓
GraphQL checks: "Is this query valid according to the schema?"
       ↓
If YES → executes the query and returns data
If NO  → returns an error immediately (query never runs)
```

## Our FAQ module example

Our schema defines what you can ask for:
```graphql
# This is defined in etc/schema.graphqls
type Faq {
    faq_id: Int
    title: String
    question: String
    answer: String
}
```

Valid query (title exists in schema):
```graphql
{ getFaq(id: 1) { title } }         ✅ Works
```

Invalid query (email does NOT exist in Faq type):
```graphql
{ getFaq(id: 1) { email } }         ❌ Error: "Cannot query field email on type Faq"
```

> **Key point:** The type system validates your query BEFORE execution. If you ask for a field that doesn't exist, you get an error instantly.

---

# 2. Type Language

## What is it?

GraphQL has its own language to define schemas, called **Schema Definition Language (SDL)**. This is what you write in Magento's `schema.graphqls` files.

## SDL syntax basics

```graphql
# This is a comment

type TypeName {
    fieldName: FieldType
}
```

## Our FAQ module's SDL

File: `app/code/Mage/PracticeGraphql/etc/schema.graphqls`

```graphql
type Faq {
    faq_id: Int
    title: String
    question: String
    answer: String
    category: String
    sort_order: Int
    is_active: Boolean
}
```

This SDL tells GraphQL:
- There's a type called `Faq`
- It has 7 fields
- Each field has a specific data type (Int, String, Boolean)

> **Key point:** SDL is the language you use to write your schema. In Magento 2, you write SDL in `.graphqls` files inside the `etc/` folder.

---

# 3. Object Types and Fields

## What is it?

**Object types** are the building blocks of a GraphQL schema. An object type represents a "thing" in your system (like a FAQ, Product, Customer).

**Fields** are the individual pieces of data inside that object type.

## Syntax

```graphql
type ObjectTypeName {
    field1: ReturnType
    field2: ReturnType
    field3: ReturnType
}
```

## Our FAQ module example

```graphql
type Faq {
    faq_id: Int           ← field returning an integer
    title: String         ← field returning text
    question: String      ← field returning text
    answer: String        ← field returning text
    category: String      ← field returning text
    sort_order: Int       ← field returning an integer
    is_active: Boolean    ← field returning true/false
}
```

Here:
- `Faq` = **Object Type** (the "thing")
- `faq_id`, `title`, `question`, etc. = **Fields** (the data)
- `Int`, `String`, `Boolean` = **Return types** (what kind of data)

## Nested Object Types

An object type can contain another object type:

```graphql
type FaqList {
    items: [Faq]               ← field returning a LIST of Faq objects
    total_count: Int           ← field returning a number
    page_info: FaqPageInfo     ← field returning another object type
}

type FaqPageInfo {
    page_size: Int
    current_page: Int
    total_pages: Int
}
```

Here `FaqList` contains:
- `items` → list of `Faq` objects (another type)
- `page_info` → a `FaqPageInfo` object (another type)

## Magento core example

```graphql
type CmsPage {
    title: String
    content: String
    meta_title: String
    page_layout: String
}

type CmsBlocks {
    items: [CmsBlock]         ← nested type
}

type CmsBlock {
    identifier: String
    title: String
    content: String
}
```

> **Key point:** Object types describe the shape of your data. Fields define what data is inside. Types can be nested inside other types.

---

# 4. Arguments

## What is it?

**Arguments** are values you pass to a field to control what data you get back. Think of them as **filters** or **parameters**.

## Syntax

```graphql
type Query {
    fieldName(argumentName: ArgumentType): ReturnType
}
```

## Our FAQ module examples

### Single required argument
```graphql
type Query {
    getFaq(id: Int!): Faq
}
```
- `id` = argument name
- `Int!` = argument type (integer, required)
- You MUST pass `id` to use this query

Usage:
```graphql
{ getFaq(id: 1) { title } }        ✅ Works
{ getFaq { title } }                ❌ Error: "id" is required
```

### Multiple optional arguments with defaults
```graphql
type Query {
    getFaqList(
        filter: FaqFilterInput              ← optional, uses core filter types
        sort: FaqSortInput                  ← optional, uses core SortEnum
        pageSize: Int = 10                  ← optional, defaults to 10
        currentPage: Int = 1                ← optional, defaults to 1
    ): FaqList
}
```

Usage:
```graphql
# No arguments — uses all defaults
{ getFaqList { items { title } } }

# With category filter (using FilterEqualTypeInput)
{ getFaqList(filter: { category: { eq: "shipping" } }) { items { title } } }

# With multiple filters + pagination
{ getFaqList(filter: { category: { eq: "payment" } }, pageSize: 5) { items { title } } }
```

### Arguments in Mutations
```graphql
type Mutation {
    createFaq(input: CreateFaqInput!): CreateFaqOutput
    updateFaq(id: Int!, input: UpdateFaqInput!): UpdateFaqOutput
    deleteFaq(id: Int!): DeleteFaqOutput
}
```

- `createFaq` takes one argument: `input` (required)
- `updateFaq` takes two arguments: `id` (required) + `input` (required)
- `deleteFaq` takes one argument: `id` (required)

## Magento core comparison

```graphql
# Magento CMS page query
type Query {
    cmsPage(
        id: Int                    ← optional (deprecated)
        identifier: String         ← optional
    ): CmsPage

    cmsBlocks(
        identifiers: [String]      ← optional, accepts a list
    ): CmsBlocks
}
```

> **Key point:** Arguments let you filter, paginate, and control what data comes back. They can be required (`!`) or optional, and can have default values.

---

# 5. The Query, Mutation & Subscription Types

## What are they?

Every GraphQL schema has **special root types** that serve as entry points:

| Root Type      | Purpose                    | REST Equivalent |
|---------------|----------------------------|-----------------|
| `Query`       | Read/fetch data            | GET             |
| `Mutation`    | Create/update/delete data  | POST/PUT/DELETE |
| `Subscription`| Real-time updates (websocket) | WebSocket    |

> Magento 2 uses `Query` and `Mutation`. `Subscription` is not used in Magento.

## Our FAQ module

### Query (reading data)
```graphql
type Query {
    getFaq(id: Int!): Faq
    getFaqList(filter: FaqFilterInput, sort: FaqSortInput, pageSize: Int = 10): FaqList
}
```

### Mutation (changing data)
```graphql
type Mutation {
    createFaq(input: CreateFaqInput!): CreateFaqOutput
    updateFaq(id: Int!, input: UpdateFaqInput!): UpdateFaqOutput
    deleteFaq(id: Int!): DeleteFaqOutput
}
```

## How the PHP resolver connects

In `schema.graphqls`, each query/mutation points to a PHP resolver class:

```graphql
type Query {
    getFaq(id: Int!): Faq
        @resolver(class: "Mage\\PracticeGraphql\\Model\\Resolver\\GetFaq")
}
```

This means: when someone runs `getFaq`, Magento calls `GetFaq.php` → `resolve()` method.

```
schema.graphqls          →  PHP Resolver Class          →  Database
getFaq(id: 1)            →  GetFaq::resolve()           →  FaqRepository->get(1)
getFaqList(filter: ..)   →  GetFaqList::resolve()       →  FaqRepository->getList()
createFaq(input: ..)     →  CreateFaq::resolve()        →  FaqRepository->save()
updateFaq(id, input)     →  UpdateFaq::resolve()        →  FaqRepository->save()
deleteFaq(id: 1)         →  DeleteFaq::resolve()        →  FaqRepository->deleteById(1)
```

## Magento core examples

```graphql
# Queries (read)
type Query {
    products(search: String): Products
    cmsPage(identifier: String): CmsPage
    customer: Customer                        ← requires auth token
    cart(cart_id: String!): Cart
}

# Mutations (write)
type Mutation {
    createCustomer(input: CustomerCreateInput!): CustomerOutput
    addProductsToCart(cartId: String!, cartItems: [CartItemInput!]!): AddProductsToCartOutput
    placeOrder(input: PlaceOrderInput): PlaceOrderOutput
}
```

> **Key point:** `Query` = read, `Mutation` = write. Each one maps to a PHP resolver class in Magento via `@resolver`.

---

# 6. Scalar Types

## What are they?

Scalar types are the **simplest, most basic types** — they represent a single value (not an object with fields). They are the "leaf" values of a query — you can't go deeper.

## 5 Built-in Scalar Types

| Type      | What it is            | Example Values              |
|-----------|-----------------------|-----------------------------|
| `String`  | Text                  | `"Hello"`, `"Shipping FAQ"` |
| `Int`     | Whole number          | `1`, `42`, `100`            |
| `Float`   | Decimal number        | `19.99`, `3.14`             |
| `Boolean` | True or False         | `true`, `false`             |
| `ID`      | Unique identifier     | `"abc123"`, `"1"`           |

> `ID` is stored as a `String` internally but signals that the value is a unique identifier.

## Our FAQ module usage

```graphql
type Faq {
    faq_id: Int           ← Int scalar
    title: String         ← String scalar
    question: String      ← String scalar
    answer: String        ← String scalar
    category: String      ← String scalar
    sort_order: Int       ← Int scalar
    is_active: Boolean    ← Boolean scalar
}
```

## Where scalars END the query

Scalars are "leaf" fields — you can't request sub-fields from them:

```graphql
# ✅ Correct — title is a String scalar, no sub-fields
{ getFaq(id: 1) { title } }

# ❌ Wrong — you can't go deeper into a scalar
{ getFaq(id: 1) { title { something } } }
```

But for object types, you MUST go deeper:
```graphql
# ❌ Wrong — FaqList is an object type, you must select sub-fields
{ getFaqList }

# ✅ Correct — select the sub-fields you want
{ getFaqList { items { title } total_count } }
```

## Custom Scalar Types

GraphQL allows custom scalars. Magento defines some:

```graphql
scalar DateTime        ← "2024-01-15 10:30:00"
scalar Money           ← monetary values
```

> **Key point:** Scalars are the basic data types (String, Int, Float, Boolean, ID). They are the end point of every query — you can't go deeper into them.

---

# 7. Enum Types

## What is it?

An **Enum** (Enumeration) is a special type that restricts a field to a **fixed set of values**. Think of it like a **dropdown menu** — only the listed options are allowed.

## Syntax

```graphql
enum EnumName {
    VALUE_ONE
    VALUE_TWO
    VALUE_THREE
}
```

## Our FAQ module enums

### FaqCategoryEnum
```graphql
enum FaqCategoryEnum {
    shipping
    returns
    payment
    account
    products
    support
    loyalty
    general
    legal
    technical
}
```

This means: category can ONLY be one of these 10 values. If you try `category: food`, GraphQL rejects it automatically.

### FaqErrorCode
```graphql
enum FaqErrorCode {
    VALIDATION_ERROR
    NOT_FOUND
    EMPTY_FIELD
    MAX_LENGTH_EXCEEDED
    INVALID_ID
    INVALID_SORT_ORDER
    SAVE_ERROR
    DELETE_ERROR
    UNDEFINED
}
```

### SortEnum (Magento Core — reused, not defined by us)
```graphql
enum SortEnum {
    ASC
    DESC
}
```

## How enums are used

### In queries (as filter arguments)
```graphql
# ✅ Valid — "shipping" is a valid FaqCategoryEnum value
{ getFaqList(filter: { category: { eq: "shipping" } }) { items { title } } }

# ❌ Invalid — "food" is NOT in the enum (when used in CreateFaqInput)
# GraphQL auto-rejects invalid enum values in mutations
```

### In mutations (as input fields)
```graphql
# ✅ Valid
mutation {
  createFaq(input: {
    title: "Test"
    question: "Test?"
    answer: "Yes"
    category: shipping        ← valid enum value
  }) { faq { faq_id } }
}

# ❌ Invalid
mutation {
  createFaq(input: {
    title: "Test"
    question: "Test?"
    answer: "Yes"
    category: invalid_value   ← NOT in enum, auto-rejected
  }) { faq { faq_id } }
}
```

## Magento core enum examples

```graphql
enum SortEnum {
    ASC
    DESC
}

enum CurrencyEnum {
    USD
    EUR
    GBP
    INR
}

enum ProductStockStatus {
    IN_STOCK
    OUT_OF_STOCK
}
```

> **Key point:** Enums restrict a field to specific allowed values. GraphQL validates enum values automatically — no PHP validation code needed for them.

---

# 8. Type Modifiers (Non-Null & List)

## What are they?

Type modifiers change the behavior of types. There are two modifiers:

### Non-Null `!`

The exclamation mark `!` means **"this value is required / will never be null"**.

```graphql
title: String       ← can return a string OR null
title: String!      ← will ALWAYS return a string, NEVER null
```

### List `[]`

Square brackets `[]` mean **"a list/array of"**.

```graphql
items: [Faq]        ← a list of Faq objects
```

## Combining Non-Null and List

| Syntax         | List can be null? | Items can be null? | Example Valid Values                  |
|---------------|-------------------|--------------------|---------------------------------------|
| `[String]`    | Yes               | Yes                | `null`, `[]`, `["a", null, "b"]`      |
| `[String!]`   | Yes               | No                 | `null`, `[]`, `["a", "b"]`            |
| `[String]!`   | No                | Yes                | `[]`, `["a", null, "b"]`              |
| `[String!]!`  | No                | No                 | `[]`, `["a", "b"]`                    |

## Our FAQ module examples

### Non-Null in arguments (required input)
```graphql
type Query {
    getFaq(id: Int!): Faq              ← id is REQUIRED
}

type Mutation {
    deleteFaq(id: Int!): DeleteFaqOutput    ← id is REQUIRED
}
```

```graphql
{ getFaq(id: 1) { title } }           ✅ Works
{ getFaq { title } }                   ❌ Error: "id" is required
```

### Non-Null in input types
```graphql
input CreateFaqInput {
    title: String!              ← REQUIRED
    question: String!           ← REQUIRED
    answer: String!             ← REQUIRED
    category: FaqCategoryEnum!  ← REQUIRED
    sort_order: Int             ← optional
    is_active: Boolean          ← optional
}

input UpdateFaqInput {
    title: String               ← optional (partial update)
    question: String            ← optional
    answer: String              ← optional
    category: FaqCategoryEnum   ← optional
    sort_order: Int             ← optional
    is_active: Boolean          ← optional
}
```

Notice:
- `CreateFaqInput` has `!` on required fields — you MUST provide title, question, answer, category
- `UpdateFaqInput` has NO `!` — all fields are optional (you only update what you send)

### List in output types
```graphql
type FaqList {
    items: [Faq]           ← list of Faq objects
    total_count: Int
}
```

### Magento core example with strict typing
```graphql
type Mutation {
    addProductsToCart(
        cartId: String!                     ← required string
        cartItems: [CartItemInput!]!        ← required list, each item required
    ): AddProductsToCartOutput
}
```

`[CartItemInput!]!` means:
- The list itself CANNOT be null (outer `!`)
- Each item in the list CANNOT be null (inner `!`)
- But the list CAN be empty `[]`

> **Key point:** `!` means required/never null. `[]` means list/array. Combine them to control exactly what's required.

---

# 9. Interface Types

## What is it?

An **Interface** is like a **contract/template**. It defines a set of fields that multiple types must include. Any type that "implements" the interface MUST have all the interface's fields.

Think of it like a **job description** — it lists minimum requirements. Different people (types) can meet those requirements while also having unique skills (extra fields).

## Syntax

```graphql
interface InterfaceName {
    field1: Type
    field2: Type
}

type ConcreteType implements InterfaceName {
    field1: Type       ← MUST include interface fields
    field2: Type       ← MUST include interface fields
    extraField: Type   ← can add extra fields
}
```

## Magento core example: ProductInterface

This is the most important interface in Magento GraphQL:

```graphql
interface ProductInterface {
    sku: String
    name: String
    price_range: PriceRange
    description: ComplexTextValue
    image: ProductImage
}
```

Now different product types implement it:

```graphql
type SimpleProduct implements ProductInterface {
    sku: String                    ← from interface
    name: String                   ← from interface
    price_range: PriceRange        ← from interface
    description: ComplexTextValue   ← from interface
    image: ProductImage            ← from interface
    # No extra fields for simple product
}

type ConfigurableProduct implements ProductInterface {
    sku: String                    ← from interface
    name: String                   ← from interface
    price_range: PriceRange        ← from interface
    description: ComplexTextValue   ← from interface
    image: ProductImage            ← from interface
    configurable_options: [ConfigurableProductOptions]  ← EXTRA field
    variants: [ConfigurableVariant]                     ← EXTRA field
}

type BundleProduct implements ProductInterface {
    sku: String                    ← from interface
    name: String                   ← from interface
    price_range: PriceRange        ← from interface
    description: ComplexTextValue   ← from interface
    image: ProductImage            ← from interface
    items: [BundleItem]            ← EXTRA field
    dynamic_sku: Boolean           ← EXTRA field
}
```

## Why is this useful?

You can query `products` and get ANY product type — they all share the common fields:

```graphql
{
  products(search: "shirt") {
    items {
      # These fields work for ALL product types (from interface)
      sku
      name
      price_range {
        minimum_price {
          final_price { value currency }
        }
      }
    }
  }
}
```

## Another Magento example: RoutableInterface

```graphql
interface RoutableInterface {
    redirect_code: Int
    relative_url: String
    type: UrlRewriteEntityTypeEnum
}

type CmsPage implements RoutableInterface {
    redirect_code: Int         ← from interface
    relative_url: String       ← from interface
    type: UrlRewriteEntityTypeEnum  ← from interface
    title: String              ← CmsPage's own field
    content: String            ← CmsPage's own field
}
```

## Our FAQ module

Our FAQ module doesn't use interfaces (it's simple), but if we had multiple FAQ types, we could:

```graphql
# Hypothetical example
interface FaqInterface {
    faq_id: Int
    title: String
    question: String
    answer: String
}

type GeneralFaq implements FaqInterface {
    faq_id: Int
    title: String
    question: String
    answer: String
}

type VideoFaq implements FaqInterface {
    faq_id: Int
    title: String
    question: String
    answer: String
    video_url: String          ← extra field
    video_duration: Int        ← extra field
}
```

> **Key point:** Interfaces define shared fields that multiple types must implement. In Magento, `ProductInterface` is the best example — all product types (Simple, Configurable, Bundle, etc.) implement it.

---

# 10. Union Types

## What is it?

A **Union** says "this field can return one of several types." Unlike interfaces, union types don't require shared fields.

Think of it like a **gift box** — you know it contains something, but it could be a book, a toy, or a shirt. You need to check what's inside.

## Syntax

```graphql
union SearchResult = Product | Category | CmsPage
```

This means `SearchResult` can be a `Product` OR a `Category` OR a `CmsPage`.

## How to query union types

Since you don't know which type you'll get, you use **inline fragments** (`... on TypeName`):

```graphql
{
  search(query: "shirt") {
    ... on Product {
      name
      sku
      price_range { minimum_price { final_price { value } } }
    }
    ... on Category {
      name
      url_path
    }
    ... on CmsPage {
      title
      content
    }
  }
}
```

The `... on Product` syntax means "IF the result is a Product, give me these fields."

## Union vs Interface

| Feature        | Interface                          | Union                           |
|---------------|------------------------------------|---------------------------------|
| Shared fields | Yes, all types share common fields | No shared fields required       |
| Use case      | Types that are similar             | Types that are completely different |
| Example       | ProductInterface (all products)    | SearchResult (product OR page)  |

## Our FAQ module

Our module doesn't need unions (single type), but a hypothetical example:

```graphql
# If search could return FAQs or CMS pages
union HelpSearchResult = Faq | CmsPage

type Query {
    searchHelp(query: String!): [HelpSearchResult]
}

# Query usage
{
  searchHelp(query: "shipping") {
    ... on Faq {
      faq_id
      title
      question
      answer
    }
    ... on CmsPage {
      title
      content
    }
  }
}
```

> **Key point:** Unions allow a field to return different types. Use inline fragments to handle each possible type. Unions are less common than interfaces in Magento.

---

# 11. Input Object Types

## What is it?

**Input types** are special types used ONLY for passing complex data as **arguments**. They are used in **Mutations** when you need to send structured data.

## Key Rule

```
type  = for OUTPUT (what you GET back)
input = for INPUT (what you SEND)
```

You CANNOT use a `type` as an argument, and you CANNOT use an `input` as a return type.

## Syntax

```graphql
input InputTypeName {
    field1: Type
    field2: Type
}
```

## Our FAQ module examples

### CreateFaqInput (all required fields for creation)
```graphql
input CreateFaqInput {
    title: String!              ← MUST provide
    question: String!           ← MUST provide
    answer: String!             ← MUST provide
    category: FaqCategoryEnum!  ← MUST provide (enum validated)
    sort_order: Int             ← optional
    is_active: Boolean          ← optional
}
```

### UpdateFaqInput (all optional for partial update)
```graphql
input UpdateFaqInput {
    title: String               ← optional
    question: String            ← optional
    answer: String              ← optional
    category: FaqCategoryEnum   ← optional
    sort_order: Int             ← optional
    is_active: Boolean          ← optional
}
```

### How they're used in Mutations
```graphql
type Mutation {
    createFaq(input: CreateFaqInput!): CreateFaqOutput     ← input type as argument
    updateFaq(id: Int!, input: UpdateFaqInput!): UpdateFaqOutput
}
```

### Usage in a query
```graphql
mutation {
  createFaq(input: {
    title: "New FAQ"
    question: "How does this work?"
    answer: "Like this!"
    category: general
    sort_order: 10
    is_active: true
  }) {
    faq {
      faq_id
      title
    }
    message
  }
}
```

## Magento core examples

```graphql
input CustomerCreateInput {
    firstname: String!
    lastname: String!
    email: String!
    password: String!
    is_subscribed: Boolean
}

input CartItemInput {
    sku: String!
    quantity: Float!
}

input PlaceOrderInput {
    cart_id: String!
}
```

## Why separate input from type?

```graphql
# ❌ WRONG — you cannot use a "type" as input
type Faq {
    faq_id: Int
    title: String
}

type Mutation {
    createFaq(input: Faq): Faq       ← ERROR! Can't use "type" as argument
}

# ✅ CORRECT — use "input" for arguments, "type" for output
input CreateFaqInput {
    title: String!
}

type Faq {
    faq_id: Int
    title: String
}

type Mutation {
    createFaq(input: CreateFaqInput!): Faq   ← Works!
}
```

> **Key point:** `input` types are for sending data (mutation arguments). `type` types are for receiving data (query/mutation responses). Never mix them.

---

# 12. Directives

## What are they?

Directives let you change the behavior of a query **without changing the query structure**. They are attached to fields or fragments using the `@` symbol.

## Built-in Directives

| Directive   | Syntax                          | Meaning                               |
|------------|----------------------------------|---------------------------------------|
| `@include` | `@include(if: Boolean!)`        | Include this field **only if** true   |
| `@skip`    | `@skip(if: Boolean!)`           | Skip this field **if** true           |

## Magento-specific Directives (used in schema.graphqls)

| Directive     | Purpose                                    |
|--------------|---------------------------------------------|
| `@resolver`  | Links a query/mutation to a PHP class       |
| `@doc`       | Adds documentation description              |
| `@cache`     | Enables caching with identity class         |
| `@deprecated`| Marks a field as deprecated with reason     |

## Client-side Directives (@include and @skip)

These are used by the client (frontend) in queries:

### @include — Show field only when condition is true
```graphql
query GetFaq($id: Int!, $showAnswer: Boolean!) {
  getFaq(id: $id) {
    faq_id
    title
    question
    answer @include(if: $showAnswer)
  }
}
```

Variables: `{ "id": 1, "showAnswer": true }` → includes answer
Variables: `{ "id": 1, "showAnswer": false }` → excludes answer from response

### @skip — Hide field when condition is true
```graphql
query GetFaqList($hideMeta: Boolean!) {
  getFaqList(filter: { category: { eq: "shipping" } }) {
    items {
      title
      question
      answer
      sort_order @skip(if: $hideMeta)
      is_active @skip(if: $hideMeta)
    }
  }
}
```

Variables: `{ "hideMeta": true }` → skips sort_order and is_active
Variables: `{ "hideMeta": false }` → includes all fields

## Server-side Directives (in schema.graphqls)

These are used by you (the developer) when defining the schema:

### @resolver — Connect to PHP class
```graphql
type Query {
    getFaq(id: Int!): Faq
        @resolver(class: "Mage\\PracticeGraphql\\Model\\Resolver\\GetFaq")
}
```

### @doc — Add description
```graphql
type Faq {
    faq_id: Int @doc(description: "FAQ ID")
    title: String @doc(description: "FAQ title")
}
```

### @cache — Enable caching
```graphql
type Query {
    getFaq(id: Int!): Faq
        @cache(cacheIdentity: "Mage\\PracticeGraphql\\Model\\Resolver\\GetFaq\\Identity")
}
```

### @deprecated — Mark field as deprecated
```graphql
type Query {
    getFaq(
        id: Int! @doc(description: "FAQ ID")
            @deprecated(reason: "Use identifier instead.")
    ): Faq
}
```

When a field is deprecated, GraphQL still works but clients get a warning that they should stop using it.

## Magento core example of @deprecated

```graphql
type Query {
    cmsPage(
        id: Int @deprecated(reason: "Use `identifier` instead.")
        identifier: String
    ): CmsPage
}
```

> **Key point:** Directives modify behavior. `@include`/`@skip` are used by clients to conditionally include fields. `@resolver`/`@doc`/`@cache`/`@deprecated` are used by developers in the schema definition.

---

# 13. Documentation (Descriptions & Comments)

## What is it?

GraphQL schemas support **documentation** so that other developers and frontend teams can understand your API.

## Comments

Lines starting with `#` are comments. They are for developers reading the code — they don't appear in the GraphQL schema.

```graphql
# This is a comment — only visible in the source file
# It will NOT appear in GraphQL introspection

type Faq {
    faq_id: Int
    title: String
}
```

## Descriptions (@doc in Magento)

Descriptions appear in **GraphQL tools** (like Postman, Altair, GraphiQL) when developers explore the API.

### Standard GraphQL descriptions (using quotes)
```graphql
"A single FAQ item"
type Faq {
    "Unique FAQ identifier"
    faq_id: Int
    "Title of the FAQ"
    title: String
}
```

### Magento's way (using @doc directive)
```graphql
type Faq @doc(description: "A single FAQ item") {
    faq_id: Int @doc(description: "Unique FAQ identifier")
    title: String @doc(description: "Title of the FAQ")
    question: String @doc(description: "The FAQ question text")
    answer: String @doc(description: "The FAQ answer text")
    category: String @doc(description: "FAQ category name")
    sort_order: Int @doc(description: "Display sort order")
    is_active: Boolean @doc(description: "Whether the FAQ is active")
}
```

Both approaches work in Magento, but `@doc` is the **Magento convention** — use it for consistency.

## Why documentation matters

When another developer opens a GraphQL client and explores your API, they see:

```
getFaq(id: Int!) : Faq
  └─ "Get a single FAQ by ID"

Arguments:
  id: Int!
    └─ "FAQ ID"

Returns Faq:
  faq_id: Int     → "Unique FAQ identifier"
  title: String   → "Title of the FAQ"
  question: String → "The FAQ question text"
  ...
```

This makes your API **self-documenting** — developers can explore it without reading your PHP code.

## Our FAQ module's complete documented schema

```graphql
enum FaqCategoryEnum @doc(description: "FAQ category values") {
    shipping
    returns
    payment
    account
    products
    support
    loyalty
    general
    legal
    technical
}

type Query {
    getFaq(
        id: Int! @doc(description: "FAQ ID")
    ): Faq
        @resolver(class: "Mage\\PracticeGraphql\\Model\\Resolver\\GetFaq")
        @doc(description: "Get a single FAQ by ID")
        @cache(cacheIdentity: "Mage\\PracticeGraphql\\Model\\Resolver\\GetFaq\\Identity")
}

type Faq @doc(description: "FAQ item") {
    faq_id: Int @doc(description: "FAQ ID")
    title: String @doc(description: "FAQ title")
    question: String @doc(description: "FAQ question")
    answer: String @doc(description: "FAQ answer")
    category: String @doc(description: "FAQ category")
    sort_order: Int @doc(description: "Display sort order")
    is_active: Boolean @doc(description: "Is FAQ active")
}
```

> **Key point:** Use `#` for code comments (not visible in tools). Use `@doc(description: "...")` for API documentation (visible in GraphQL tools). Always document your schema — it's one of GraphQL's biggest advantages over REST.

---

# Summary: All Schema & Type Concepts

| #  | Concept          | What it does                                        | FAQ Module Example                     |
|----|------------------|-----------------------------------------------------|----------------------------------------|
| 1  | Type System      | Validates queries against schema                    | Rejects unknown fields automatically   |
| 2  | Type Language     | SDL syntax to define schema                         | `schema.graphqls` file                 |
| 3  | Object Types      | Define a "thing" with fields                        | `type Faq { title, question, ... }`    |
| 4  | Arguments         | Parameters to filter/control queries                | `getFaq(id: Int!)`                     |
| 5  | Query/Mutation    | Read vs Write entry points                          | `getFaq` vs `createFaq`               |
| 6  | Scalar Types      | Basic types (String, Int, Float, Boolean, ID)       | `title: String`, `faq_id: Int`         |
| 7  | Enum Types        | Restricted set of values                            | `FaqCategoryEnum { shipping, ... }`    |
| 8  | Type Modifiers    | `!` = required, `[]` = list                         | `id: Int!`, `items: [Faq]`            |
| 9  | Interfaces        | Shared field contract for multiple types            | `ProductInterface` in Magento          |
| 10 | Union Types       | Field can return one of several types               | `SearchResult = Product \| Category`   |
| 11 | Input Types       | Special types for mutation arguments                | `input CreateFaqInput { ... }`         |
| 12 | Directives        | Modify query/schema behavior                        | `@resolver`, `@doc`, `@include`        |
| 13 | Documentation     | Self-documenting API descriptions                   | `@doc(description: "FAQ title")`       |

---

## Next Steps

After learning Schemas & Types, explore these docs in the `Docs/` folder:
- [graphql-api-guide.md](graphql-api-guide.md) — Complete API guide with query/mutation examples, aliases, fragments, variables, and directives in action
