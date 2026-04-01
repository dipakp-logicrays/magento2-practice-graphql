# Magento 2 GraphQL - Interview Questions & Answers

## Beginner Level

---

### Q1: What is GraphQL and how is it different from REST API in Magento 2?

- GraphQL is a **query language for APIs** developed by Facebook that allows clients to request exactly the data they need
- In REST, each endpoint returns a **fixed structure** of data (over-fetching), while GraphQL lets you **pick specific fields** you want
- REST uses **multiple URLs** for different resources (`/V1/products`, `/V1/categories`), but GraphQL uses a **single endpoint** (`/graphql`)
- GraphQL supports **fetching multiple resources in a single request**, reducing the number of API calls compared to REST
- Magento 2 supports **both REST and GraphQL** — REST is mainly used for admin/backend integrations, GraphQL is recommended for **headless frontend** (PWA, React, Vue)

---

### Q2: What is the GraphQL endpoint in Magento 2 and what HTTP method does it use?

- The GraphQL endpoint in Magento 2 is `https://your-domain.com/graphql`
- It always uses the **POST** HTTP method for all operations (queries and mutations)
- The request body is sent as **JSON** with a `query` key containing the GraphQL query string
- The `Content-Type` header must be set to `application/json`
- You can optionally pass a `Store` header (e.g., `Store: default`) for multi-store setups

---

### Q3: What is the difference between a Query and a Mutation in GraphQL?

- A **Query** is used to **read/fetch** data — it's equivalent to a GET request in REST
- A **Mutation** is used to **create, update, or delete** data — it's equivalent to POST/PUT/DELETE in REST
- Queries are defined inside `type Query { }` block in the schema
- Mutations are defined inside `type Mutation { }` block in the schema
- In Magento 2, examples of queries are `products`, `cmsPage`, `cart` and examples of mutations are `createCustomer`, `addProductsToCart`, `placeOrder`

---

### Q4: What file is used to define GraphQL schema in a Magento 2 module?

- The schema is defined in `etc/schema.graphqls` file inside the module
- This file uses **Schema Definition Language (SDL)** — GraphQL's own syntax for defining types
- It defines **queries, mutations, types, input types, enums**, and their relationships
- Each query/mutation is linked to a **PHP resolver class** using the `@resolver` directive
- Magento **merges all `schema.graphqls` files** from all modules into a single unified schema at runtime

---

### Q5: What are Scalar types in GraphQL? Name the built-in ones.

- Scalar types are the **most basic, primitive types** that represent a single value (no sub-fields)
- The 5 built-in scalar types are: **String** (text), **Int** (whole number), **Float** (decimal), **Boolean** (true/false), **ID** (unique identifier)
- Scalars are the **"leaf" values** of any query — you cannot go deeper into them
- Magento 2 also defines custom scalars like **DateTime** for date-time values
- Example: in `type Faq { title: String, faq_id: Int, is_active: Boolean }` — String, Int, Boolean are all scalar types

---

### Q6: What is a Resolver in Magento 2 GraphQL?

- A Resolver is a **PHP class** that handles the logic for a specific GraphQL query or mutation
- It is similar to a **Controller** in the REST API — it's the entry point where your PHP code runs
- Every resolver must implement `Magento\Framework\GraphQl\Query\ResolverInterface` and define a `resolve()` method
- The `resolve()` method receives `$args` (query arguments), `$context` (store/customer info), and `$info` (requested fields)
- The resolver must **return an array** whose keys match the field names defined in the `schema.graphqls` type

---

### Q7: What is the `@resolver` directive in schema.graphqls?

- The `@resolver` directive **connects a GraphQL query/mutation to a PHP resolver class**
- It tells Magento which PHP class should handle the request when that query/mutation is called
- Syntax: `@resolver(class: "Vendor\\Module\\Model\\Resolver\\ClassName")`
- Without `@resolver`, the query/mutation would have no PHP logic and would not work
- Example: `getFaq(id: Int!): Faq @resolver(class: "Mage\\PracticeGraphql\\Model\\Resolver\\GetFaq")`

---

### Q8: What does the `!` (exclamation mark) mean in GraphQL?

- The `!` mark means the field or argument is **Non-Null (required)** — it can never be null
- When used in arguments like `id: Int!`, it means the client **must provide** this value or GraphQL rejects the request automatically
- When used in return types like `name: String!`, it means the server **guarantees** this field will never return null
- You can combine it with lists: `[String!]!` means the list is required AND every item in the list is required
- GraphQL validates Non-Null constraints **before the resolver even runs**, saving unnecessary PHP execution

---

### Q9: What is an Enum type in GraphQL?

- An Enum (Enumeration) is a special type that **restricts a field to a fixed set of allowed values**
- It acts like a **dropdown menu** — only the listed options are accepted, anything else is rejected
- GraphQL **automatically validates** enum values — no PHP validation code needed
- In Magento, common enums include `SortEnum { ASC, DESC }`, `CurrencyEnum { USD, EUR }`, `ProductStockStatus { IN_STOCK, OUT_OF_STOCK }`
- Example: `enum FaqCategoryEnum { shipping, returns, payment, general }` — passing `category: food` would be auto-rejected

---

### Q10: What are the required files to create a basic GraphQL module in Magento 2?

- `registration.php` — Registers the module with Magento
- `etc/module.xml` — Declares the module name and dependencies (must depend on `Magento_GraphQl`)
- `etc/schema.graphqls` — Defines the GraphQL schema (queries, mutations, types)
- `Model/Resolver/YourResolver.php` — PHP class that implements `ResolverInterface` and handles the query logic
- Optionally `etc/di.xml` for dependency injection preferences if your resolver uses repositories or custom services

---

## Intermediate Level

---

### Q11: Explain the `resolve()` method parameters in a GraphQL Resolver.

- `Field $field` — Contains metadata about the field being resolved (field name, return type, directives)
- `$context` — Holds request context including **store ID**, **customer authentication** data, and extension attributes. Access via `$context->getExtensionAttributes()->getStore()->getId()`
- `ResolveInfo $info` — Contains information about **which fields the client requested** in their query, useful for optimizing data fetching
- `?array $value` — Contains **parent resolver's data** when this resolver is nested inside another type. It's `null` for root-level queries
- `?array $args` — Contains the **arguments passed by the client** in the query (e.g., `$args['id']` for `getFaq(id: 1)`)

---

### Q12: What is the difference between `type` and `input` in GraphQL?

- `type` is used for **output** — it defines the shape of data the server **returns** to the client
- `input` is used for **input** — it defines the shape of data the client **sends** to the server (used in mutation arguments)
- You **cannot use a `type` as an argument** and you **cannot use an `input` as a return type** — they are strictly separated
- `input` types are typically used with mutations: `createFaq(input: CreateFaqInput!): FaqOutput`
- In `input` types, fields can be marked required (`!`) to enforce validation: `input CreateFaqInput { title: String!, question: String! }`

---

### Q13: How do you extend an existing Magento core GraphQL type?

- You can add custom fields to existing core types by simply **re-declaring the type** in your module's `schema.graphqls`
- Magento **merges** all schema definitions — your new fields are added alongside the existing core fields
- Each new field needs its own `@resolver` directive pointing to a PHP class that returns the data
- Example: Adding `faq_enabled` to StoreConfig: `type StoreConfig { faq_enabled: Boolean @resolver(class: "...") }`
- This works for any core type — `StoreConfig`, `ProductInterface`, `Cart`, `Customer`, `CmsPage`, etc. — without modifying core files

---

### Q14: What is a DataProvider in Magento 2 GraphQL and why is it used?

- A DataProvider is a **separate PHP class** responsible for fetching data from the database
- It follows the **separation of concerns** principle — the Resolver handles request/validation, the DataProvider handles data fetching
- The Resolver calls the DataProvider's methods and the DataProvider uses **Repositories** or **Collections** to get data
- This pattern makes the code **testable, reusable, and maintainable** — the same DataProvider can be used by multiple resolvers
- Example: In Magento CMS module, `Resolver\Page.php` calls `DataProvider\Page.php` which uses `PageRepositoryInterface` to fetch CMS page data

---

### Q15: How does GraphQL caching work in Magento 2?

- GraphQL caching is enabled using the `@cache` directive on query definitions: `@cache(cacheIdentity: "Vendor\\Module\\Model\\Resolver\\Identity")`
- The cache identity class must implement `Magento\Framework\GraphQl\Query\Resolver\IdentityInterface` with a `getIdentities()` method
- The `getIdentities()` method returns **cache tags** (e.g., `['faq', 'faq_1']`) that Magento uses to identify and invalidate cached responses
- When the underlying data changes (e.g., FAQ is updated), Magento invalidates the cache using these tags
- Caching is typically used only on **Query** types (reads), not on **Mutation** types (writes)

---

### Q16: What is the `$context` object and how do you get store and customer info from it?

- `$context` is an instance of `Magento\GraphQl\Model\Query\ContextInterface` passed to every resolver
- To get the **current store ID**: `$context->getExtensionAttributes()->getStore()->getId()`
- To check if the **customer is logged in**: `$context->getExtensionAttributes()->getIsCustomer()`
- To get the **customer ID**: `$context->getUserId()` — returns 0 if guest
- The context is automatically populated by Magento based on the request headers (`Store` header and `Authorization: Bearer` token)

---

### Q17: How do you handle errors and exceptions in GraphQL resolvers?

There are **two approaches** to error handling in Magento 2 GraphQL:

**Approach 1: Throwing exceptions (used in Queries)**
- Use `GraphQlInputException` for **validation errors**: `throw new GraphQlInputException(__('Title is required.'))`
- Use `GraphQlNoSuchEntityException` for **not found errors**: `throw new GraphQlNoSuchEntityException(__('FAQ not found.'))`
- Use `GraphQlAuthorizationException` for **permission errors**: `throw new GraphQlAuthorizationException(__('Not authorized.'))`
- Returns errors in top-level `errors` array: `{ "errors": [{ "message": "...", "category": "graphql-input" }] }`

**Approach 2: Structured `user_errors` array (used in Mutations — recommended by Magento core)**
- Instead of throwing exceptions, mutations return a `user_errors` array inside the response data
- Each error has `message` (human-readable), `code` (machine-readable enum), and `field` (which field caused it)
- This allows returning **multiple validation errors at once** instead of stopping at the first error
- Magento core uses this pattern in Wishlist (`WishListUserInputError`) and Cart (`CartUserInputError`) modules
- Example: `{ "data": { "createFaq": { "faq": null, "user_errors": [{ "message": "Title required", "code": "EMPTY_FIELD", "field": "title" }] } } }`

---

### Q18: What are Fragments in GraphQL and why are they useful?

- Fragments are **reusable sets of fields** that you define once and include in multiple places using `...FragmentName` syntax
- They reduce **code duplication** — instead of repeating the same fields in multiple queries, you define them once in a fragment
- Syntax: `fragment FaqFields on Faq { faq_id, title, question, answer }` then use as `...FaqFields`
- Fragments must specify the type they apply to using `on TypeName`
- They are especially useful when using **aliases** (calling the same query multiple times with different arguments)

---

### Q19: What are Aliases in GraphQL and when do you need them?

- Aliases let you **rename the result** of a field in the response to avoid naming conflicts
- They are required when you call the **same query multiple times** with different arguments in a single request
- Syntax: `aliasName: queryName(args) { fields }` — e.g., `shippingFaqs: getFaqList(filter: { category: { eq: "shipping" } }) { items { title } }`
- Without aliases, two calls to `getFaqList` would create duplicate keys in the JSON response, which is invalid
- The alias only affects the **response key name** — it doesn't change anything on the server side

---

### Q20: What are Variables in GraphQL and why should you use them?

- Variables allow you to pass **dynamic values** to a query without hardcoding them in the query string
- They are defined in the query signature: `query GetFaq($faqId: Int!) { getFaq(id: $faqId) { title } }`
- Variable values are passed as a **separate JSON object**: `{ "variables": { "faqId": 1 } }`
- They **prevent GraphQL injection** by separating the query structure from the data
- Variables are **required in production** frontend apps (React, Vue, Angular) — hardcoded values are only used for testing

---

## Advanced Level

---

### Q21: What is the difference between Interface and Union types in GraphQL?

- An **Interface** defines a set of **shared fields** that multiple types must implement — all implementing types guarantee those fields exist
- A **Union** says a field can return **one of several unrelated types** — no shared fields are required
- In Magento, `ProductInterface` is the best example of an interface — all product types (Simple, Configurable, Bundle) implement it
- Unions require **inline fragments** (`... on TypeName`) to query type-specific fields since there are no guaranteed common fields
- Use interfaces when types are **similar** (all products share sku, name, price); use unions when types are **completely different** (search result can be a product OR a CMS page)

---

### Q22: How does Magento 2 merge multiple schema.graphqls files?

- Magento collects all `schema.graphqls` files from all enabled modules during compilation
- It uses a **regex-based parser** (`GraphQlReader::parseTypes()`) to split each file into individual type definitions
- Types with the **same name** from different modules are **merged** — fields are combined, not replaced
- For `type Query` and `type Mutation`, fields from all modules are merged into a single root Query/Mutation type
- Important: Avoid fancy comments containing GraphQL keywords (like `# INPUT TYPES`) as Magento's regex parser may incorrectly match them as type definitions

---

### Q23: How do you add authentication/authorization to a GraphQL mutation?

- Check if the customer is logged in using `$context->getExtensionAttributes()->getIsCustomer()`
- Get the customer ID using `$context->getUserId()` — returns `0` for guest users
- Throw `GraphQlAuthorizationException` if the user is not authorized: `throw new GraphQlAuthorizationException(__('Customer must be logged in.'))`
- The customer token is passed via the `Authorization: Bearer <token>` header — Magento automatically populates `$context` from this
- For admin-level operations, you can check ACL permissions or restrict mutations to specific customer groups

---

### Q24: What are Directives in GraphQL? Explain both client-side and server-side directives.

- Directives modify the behavior of a query or schema using the `@` syntax
- **Client-side directives** (used in queries): `@include(if: Boolean!)` conditionally includes a field, `@skip(if: Boolean!)` conditionally skips a field
- **Server-side directives** (used in schema.graphqls): `@resolver(class: "...")` links to PHP class, `@doc(description: "...")` adds documentation, `@cache(cacheIdentity: "...")` enables caching
- `@deprecated(reason: "...")` marks a field as deprecated — clients get a warning but it still works. Example: `id: Int @deprecated(reason: "Use identifier instead.")`
- Directives are essential for building flexible frontends — e.g., `answer @include(if: $showAnswer)` lets the UI toggle field visibility without changing the query

---

### Q25: What is Batch Resolving and how does it improve GraphQL performance?

- Batch resolving (also called **DataLoader pattern**) collects multiple individual resolve calls and executes them as a **single database query**
- Without batching, a list of 50 FAQs with a nested `category` resolver would make **50 separate DB queries** (N+1 problem)
- Magento provides `Magento\Framework\GraphQl\Query\Resolver\BatchServiceContractResolverInterface` for batch resolving
- The batch resolver collects all IDs first, makes **one query** to fetch all data, then distributes results to each individual resolve call
- This is critical for **nested resolvers** and **list queries** where the same type of data is fetched multiple times

---

### Q26: How do you implement pagination in Magento 2 GraphQL?

- Define pagination arguments in the schema: `pageSize: Int = 10` and `currentPage: Int = 1`
- In the resolver, apply pagination to `SearchCriteriaBuilder`: `$searchCriteriaBuilder->setPageSize($pageSize)` and `->setCurrentPage($currentPage)`
- Return pagination metadata in a `page_info` object: `page_size`, `current_page`, `total_pages` (calculated as `ceil(total_count / pageSize)`)
- Always validate that `pageSize > 0` and `currentPage > 0` before processing to prevent errors
- Magento core uses this same pattern for products, orders, and other list queries — follow the convention of returning `items`, `total_count`, and `page_info`

---

### Q27: How does GraphQL introspection work and why is it important?

- Introspection is GraphQL's ability to **describe its own schema** — clients can query the schema to discover available types, fields, and arguments
- Tools like **Altair, GraphiQL, Postman** use introspection to show the **Docs panel** with all available queries, mutations, and types
- The introspection query uses special fields like `__schema`, `__type`, and `__typename` to explore the schema
- `@doc(description: "...")` directives appear in introspection results, making your API **self-documenting**
- In production, introspection can be **disabled** for security (to prevent exposing your full API structure to attackers) via Magento configuration

---

### Q28: What is the `__typename` field in GraphQL?

- `__typename` is a **built-in meta field** that returns the name of the object type at runtime
- It is automatically available on every type — you don't need to define it in your schema
- It's essential when working with **interfaces and unions** to determine which concrete type was returned
- Example: querying `products { items { __typename name } }` might return `"__typename": "SimpleProduct"` or `"__typename": "ConfigurableProduct"`
- Frontend frameworks like Apollo Client use `__typename` for **cache management** — it helps identify and store different types correctly

---

### Q29: How do you test GraphQL queries in Magento 2?

- **Altair GraphQL Client** (browser extension) — visual interface for testing queries with docs panel
- **Postman** — send POST requests to `/graphql` with JSON body containing the query
- **cURL** — command-line testing: `curl -X POST /graphql -H "Content-Type: application/json" -d '{"query": "{ getFaq(id:1) { title } }"}'`
- **Magento Integration Tests** — write PHP tests extending `Magento\TestFramework\TestCase\GraphQlAbstract` and use `$this->graphQlQuery()` and `$this->graphQlMutation()`
- **GraphQL Playground** — standalone tool that connects to your endpoint and provides an interactive IDE with autocomplete and schema exploration

---

### Q30: What are the best practices for building GraphQL APIs in Magento 2?

- Always use **Repository pattern** in resolvers instead of directly accessing models or collections — follow Magento service contracts
- Add proper **validation** in resolvers — check required fields, data types, max lengths, and business rules before saving
- Use **`@doc` descriptions** on every type, field, and argument — GraphQL APIs should be self-documenting
- Implement **cache identity classes** for queries that fetch data — this significantly improves performance for headless frontends
- Follow the **input/output separation** — use `input` types for mutation arguments and `type` for responses; never mix them
- Return **meaningful error messages** using proper GraphQL exception classes (`GraphQlInputException`, `GraphQlNoSuchEntityException`, `GraphQlAuthorizationException`)
- Use **Enums** for fields with fixed values (categories, statuses, sort fields) — they provide automatic validation and better documentation

---

### Q31: How do you handle file uploads via GraphQL in Magento 2?

- GraphQL specification **does not natively support file uploads** — it's designed for structured data (JSON), not binary files
- Magento uses a **two-step approach**: first upload the file via REST API, then reference the uploaded file path in a GraphQL mutation
- For product images, Magento provides REST endpoint `/V1/products/{sku}/media` to upload, then you reference the image in GraphQL
- Some implementations use **Base64 encoding** to send file data as a string field in mutations, but this increases payload size significantly
- The community `graphql-multipart-request-spec` exists for multipart uploads, but Magento does not support it out of the box

---

### Q32: What is the difference between `SearchCriteriaBuilder` and `FilterGroupBuilder` in GraphQL resolvers?

- `SearchCriteriaBuilder` is the **primary tool** for building queries with filters, sorting, and pagination in resolvers
- Filters added via `addFilter()` within the same builder are combined with **AND** logic by default
- `FilterGroupBuilder` is used when you need **OR** logic — filters within the same filter group are ORed together
- For complex queries like "category = shipping OR category = payment", you need `FilterGroupBuilder` to create an OR condition
- In most GraphQL resolvers, `SearchCriteriaBuilder` with simple `addFilter()` calls is sufficient; `FilterGroupBuilder` is needed only for advanced filtering scenarios

---

### Q33: How do you deprecate a GraphQL field in Magento 2?

- Use the `@deprecated` directive with a `reason` parameter: `id: Int @deprecated(reason: "Use identifier instead.")`
- Deprecated fields **still work** — they don't break existing clients, but tools like Altair show a warning
- The deprecation reason appears in **introspection results** and documentation, guiding developers to use the replacement
- Magento core uses this pattern: `cmsPage(id: Int @deprecated(reason: "Use identifier instead."), identifier: String): CmsPage`
- Best practice: always provide a **migration path** in the reason — tell developers which field to use instead, don't just mark it deprecated

---

### Q34: Explain the full request lifecycle of a GraphQL query in Magento 2.

- **Step 1**: Client sends a POST request to `/graphql` with the query in the JSON body
- **Step 2**: Magento's `GraphQl` module receives the request, parses the query string, and **validates it against the merged schema** (checks types, required fields, enum values)
- **Step 3**: If validation passes, Magento resolves the query by finding the **@resolver class** for each requested field and calling its `resolve()` method
- **Step 4**: The resolver executes business logic (fetching from repositories, applying filters), and returns a **PHP array** matching the schema type structure
- **Step 5**: Magento converts the resolver's array into a **JSON response**, including only the fields the client requested, and sends it back with appropriate cache headers

---

### Q35: How do you handle rate limiting and security for GraphQL in Magento 2?

- GraphQL is vulnerable to **query complexity attacks** — a deeply nested query can overload the server; Magento has a default **query depth limit**
- Enable **CORS headers** properly to restrict which domains can access your GraphQL endpoint
- **Disable introspection** in production to prevent attackers from discovering your full API structure
- Use **customer tokens** (`Authorization: Bearer`) for authenticated operations and validate token expiry
- Implement **rate limiting** at the web server level (Nginx/Apache) since Magento doesn't have built-in GraphQL rate limiting — limit requests per IP per minute to prevent abuse

---

## Practical / Hands-On Questions

---

### Q36: What tools can you use to run and test GraphQL queries in the browser?

- **Altair GraphQL Client** — Chrome/Firefox extension with built-in Docs panel, syntax highlighting, variable support, and request history. Recommended for Magento development
- **GraphiQL** — Facebook's official in-browser GraphQL IDE with autocomplete and documentation explorer. Available as a Chrome extension or standalone app
- **Postman** — Popular API testing tool that supports GraphQL with a dedicated GraphQL body type, variable support, and collection organization
- **ChromeiQL** — Lightweight Chrome extension specifically for running GraphQL queries, supports headers and variables
- **Insomnia** — REST/GraphQL client with environment variables, code generation, and team collaboration features
- **Browser DevTools (Network tab)** — You can inspect GraphQL requests/responses in Chrome DevTools > Network tab > filter by `graphql` to see the exact payload and response

---

### Q37: How do you set up Altair GraphQL Client to work with Magento 2?

- Install the **Altair GraphQL Client** extension from Chrome Web Store or Firefox Add-ons
- Set the URL to your Magento 2 GraphQL endpoint: `http://your-domain.com/graphql`
- Set the HTTP method to **POST** (GraphQL always uses POST)
- In the **Headers** section, add: `Content-Type: application/json`
- For multi-store, add the **Store** header: `Store: default` (or your store code like `Store: us_en`)
- Click the **Docs** button on the right side to load the schema documentation via introspection — you can browse all available queries, mutations, and types
- For authenticated queries, add the **Authorization** header: `Authorization: Bearer <customer_token>`

---

### Q38: How do you run a basic GraphQL query in the browser using Altair/Postman?

- Open Altair or Postman and set the endpoint to `http://your-domain.com/graphql` with POST method
- Write your query in the query editor:
  ```graphql
  {
    products(search: "bag") {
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
      }
    }
  }
  ```
- Click **Send Request** — the response appears in the right panel as JSON
- To use **variables**, define them in the query: `query($search: String) { products(search: $search) { items { name } } }` and add variables in the Variables panel: `{ "search": "bag" }`
- To pass **headers**, go to the Headers tab and add `Content-Type: application/json` and any other required headers

---

### Q39: How do you run a GraphQL mutation in the browser?

- Mutations follow the same setup as queries — POST to `/graphql` with `Content-Type: application/json`
- Always start with the `mutation` keyword:
  ```graphql
  mutation {
    createCustomer(input: {
      firstname: "John"
      lastname: "Doe"
      email: "john@example.com"
      password: "Test@12345"
    }) {
      customer {
        firstname
        lastname
        email
      }
    }
  }
  ```
- For mutations that require authentication (like `updateCustomer`, `placeOrder`), you must add the `Authorization: Bearer <token>` header
- To get a customer token, first run the `generateCustomerToken` mutation:
  ```graphql
  mutation {
    generateCustomerToken(email: "john@example.com", password: "Test@12345") {
      token
    }
  }
  ```
- Copy the returned token and add it as a header: `Authorization: Bearer <paste-token-here>`

---

### Q40: How do you use filters in Magento 2 GraphQL queries? Explain with examples.

- Magento provides a `FilterInput` system with operators like `eq`, `in`, `like`, `gt`, `lt`, `from`, `to` for filtering data
- **eq (equals)** — exact match:
  ```graphql
  { products(filter: { sku: { eq: "24-MB01" } }) { items { name sku } } }
  ```
- **in (in list)** — match any value from a list:
  ```graphql
  { products(filter: { sku: { in: ["24-MB01", "24-MB02", "24-WB04"] } }) { items { name sku } } }
  ```
- **like (pattern match)** — use `%` as wildcard:
  ```graphql
  { products(filter: { name: { like: "%bag%" } }) { items { name sku } } }
  ```
- **price range (from/to)** — filter by range:
  ```graphql
  { products(filter: { price: { from: "10", to: "50" } }) { items { name price_range { minimum_price { final_price { value } } } } } }
  ```
- **category filter** — filter products by category ID:
  ```graphql
  { products(filter: { category_id: { eq: "5" } }) { items { name sku } total_count } }
  ```

---

### Q41: How do you combine multiple filters in a single GraphQL query?

- Multiple filters inside the `filter` argument are combined with **AND** logic by default:
  ```graphql
  {
    products(filter: {
      price: { from: "10", to: "100" }
      name: { like: "%shirt%" }
      category_id: { eq: "5" }
    }) {
      items { name sku }
      total_count
    }
  }
  ```
  This returns products where price is 10-100 **AND** name contains "shirt" **AND** category is 5
- For **OR** logic within the same field, use the `in` operator:
  ```graphql
  { products(filter: { sku: { in: ["24-MB01", "24-WB04"] } }) { items { name } } }
  ```
- Combine **filters with sorting**:
  ```graphql
  {
    products(filter: { price: { from: "20" } }, sort: { price: ASC }, pageSize: 10) {
      items { name price_range { minimum_price { final_price { value } } } }
    }
  }
  ```
- Combine **filters with pagination**:
  ```graphql
  {
    products(filter: { name: { like: "%bag%" } }, pageSize: 5, currentPage: 2) {
      items { name sku }
      total_count
      page_info { page_size current_page total_pages }
    }
  }
  ```
- In custom modules like our FAQ module, you can implement similar filtering:
  ```graphql
  { getFaqList(filter: { category: { eq: "shipping" }, title: { match: "free" } }, pageSize: 5) { items { title question } total_count } }
  ```

---

### Q42: How do you sort results in Magento 2 GraphQL queries?

- Magento product queries use the `sort` argument with field name and direction:
  ```graphql
  { products(search: "shirt", sort: { name: ASC }) { items { name sku } } }
  ```
- Sort by **price descending** (highest first):
  ```graphql
  { products(search: "bag", sort: { price: DESC }) { items { name price_range { minimum_price { final_price { value } } } } } }
  ```
- Sort by **relevance** (default for search queries):
  ```graphql
  { products(search: "shirt", sort: { relevance: DESC }) { items { name } } }
  ```
- In custom modules, sorting is implemented via `SearchCriteriaBuilder` and `SortOrderBuilder` in the resolver
- Our FAQ module supports sorting via FaqSortInput: `{ getFaqList(sort: { title: DESC }) { items { title category } } }`

---

### Q43: How do you implement pagination in GraphQL queries? Show a complete example.

- Magento uses `pageSize` and `currentPage` arguments for pagination:
  ```graphql
  {
    products(search: "shirt", pageSize: 5, currentPage: 1) {
      items {
        name
        sku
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
- `pageSize` controls how many items per page (default varies by query)
- `currentPage` specifies which page to fetch (starts from 1)
- `total_count` returns the total number of matching items across all pages
- `page_info.total_pages` is calculated as `ceil(total_count / pageSize)` — helps the frontend build pagination controls
- To get the **next page**, simply increment `currentPage`: `currentPage: 2`, `currentPage: 3`, etc.

---

### Q44: How do you debug GraphQL queries in Magento 2?

- **Check the response errors** — GraphQL returns structured error messages with `message` and `category` fields. Read them carefully — they often tell you exactly what's wrong
- **Enable Magento developer mode**: `bin/magento deploy:mode:set developer` — this shows detailed error messages and stack traces in GraphQL responses
- **Check Magento logs** — errors are logged in `var/log/exception.log`, `var/log/system.log`, and `var/log/graphql/debug.log`
- **Browser DevTools** — Open Chrome DevTools > Network tab > filter requests by `graphql` to inspect the exact request payload, response, status code, and timing
- **Xdebug** — Set breakpoints in your resolver's `resolve()` method to step through the code. In PhpStorm, configure Xdebug with the `XDEBUG_SESSION` cookie or query parameter
- **Add temporary logging** in your resolver: `$writer = new \Laminas\Log\Writer\Stream(BP . '/var/log/graphql-debug.log'); $logger = new \Laminas\Log\Logger(); $logger->addWriter($writer); $logger->info(print_r($args, true));`
- **Test incrementally** — start with the simplest possible query (e.g., `{ getFaq(id: 1) { title } }`) and gradually add more fields/arguments to isolate the problem

---

### Q45: What are common GraphQL errors in Magento 2 and how do you fix them?

- **"Cannot query field X on type Y"** — You're requesting a field that doesn't exist in the type. Check your `schema.graphqls` for typos or missing field definitions
- **"Field X of required type Y! was not provided"** — A required argument (marked with `!`) is missing. Add the required argument to your query
- **"Syntax Error: Unexpected Name"** — Your `schema.graphqls` has a syntax error. Common cause: comments containing GraphQL keywords like `INPUT`, `ENUM`, `TYPE` that Magento's regex parser matches incorrectly
- **"Internal server error"** — Usually a PHP error in the resolver. Check `var/log/exception.log` for the stack trace. Common causes: null pointer, missing dependency injection, repository exception
- **"The current customer isn't authorized"** — The mutation requires authentication but no valid `Authorization: Bearer <token>` header was provided, or the token has expired
- **Empty response / null data** — The resolver is returning data with keys that don't match the field names in `schema.graphqls`. Ensure array keys exactly match the type field names
- **"Module schema.graphqls not loading"** — Run `bin/magento setup:di:compile && bin/magento cache:flush`. If still not loading, check the file for syntax errors

---

### Q46: How do you get a customer token and use it for authenticated GraphQL queries?

- **Step 1**: Generate a customer token using the `generateCustomerToken` mutation:
  ```graphql
  mutation {
    generateCustomerToken(email: "customer@example.com", password: "Password123") {
      token
    }
  }
  ```
- **Step 2**: Copy the returned token from the response: `{ "data": { "generateCustomerToken": { "token": "abc123xyz..." } } }`
- **Step 3**: Add the token as an `Authorization` header in your next request: `Authorization: Bearer abc123xyz...`
- **Step 4**: Now you can run authenticated queries like:
  ```graphql
  { customer { firstname lastname email addresses { city street postcode } } }
  ```
- The token has an **expiration time** (configurable in Admin: Stores > Configuration > Services > OAuth > Access Token Expiration). After expiry, you need to generate a new token
- For **admin token**, use `generateAdminToken` mutation or REST API `/V1/integration/admin/token`

---

### Q47: How do you fetch CMS pages and blocks via GraphQL in Magento 2?

- **Get a CMS page by identifier**:
  ```graphql
  {
    cmsPage(identifier: "home") {
      title
      content
      content_heading
      meta_title
      meta_description
      url_key
    }
  }
  ```
- **Get CMS blocks by identifiers** (pass an array):
  ```graphql
  {
    cmsBlocks(identifiers: ["footer-links", "contact-info"]) {
      items {
        identifier
        title
        content
      }
    }
  }
  ```
- The `content` field returns **raw HTML** — the frontend framework needs to render it
- CMS pages support **widget directives** — Magento processes `{{widget ...}}` and `{{block ...}}` directives before returning the content
- Both queries support **caching** via cache identity classes — the response is cached and invalidated when the CMS content changes in admin

---

### Q48: How do you fetch product details with all variations using GraphQL?

- **Simple product query**:
  ```graphql
  {
    products(filter: { sku: { eq: "24-MB01" } }) {
      items {
        name
        sku
        __typename
        description { html }
        price_range {
          minimum_price {
            regular_price { value currency }
            final_price { value currency }
            discount { amount_off percent_off }
          }
        }
        image { url label }
        media_gallery { url label }
        stock_status
      }
    }
  }
  ```
- **Configurable product with options and variants**:
  ```graphql
  {
    products(filter: { sku: { eq: "MH01" } }) {
      items {
        name
        sku
        ... on ConfigurableProduct {
          configurable_options {
            label
            attribute_code
            values {
              label
              value_index
              swatch_data { value }
            }
          }
          variants {
            product {
              sku
              name
              price_range { minimum_price { final_price { value } } }
              stock_status
            }
            attributes {
              label
              code
              value_index
            }
          }
        }
      }
    }
  }
  ```
- Use `__typename` to identify the product type: `SimpleProduct`, `ConfigurableProduct`, `BundleProduct`, `GroupedProduct`
- Use `... on ConfigurableProduct { }` inline fragment to access configurable-specific fields like `configurable_options` and `variants`
- Use `media_gallery` for all product images and `image`, `small_image`, `thumbnail` for specific image roles

---

### Q49: How do you work with the cart (add to cart, view cart) using GraphQL?

- **Step 1**: Create an empty cart and get the cart ID:
  ```graphql
  mutation { createEmptyCart }
  ```
  Response: `{ "data": { "createEmptyCart": "abc123cartid" } }`
- **Step 2**: Add products to cart:
  ```graphql
  mutation {
    addProductsToCart(
      cartId: "abc123cartid"
      cartItems: [
        { sku: "24-MB01", quantity: 2 }
        { sku: "24-WB04", quantity: 1 }
      ]
    ) {
      cart {
        items {
          product { name sku }
          quantity
          prices { price { value currency } row_total { value } }
        }
        prices {
          grand_total { value currency }
          subtotal_including_tax { value }
        }
      }
      user_errors { code message }
    }
  }
  ```
- **Step 3**: View cart contents:
  ```graphql
  {
    cart(cart_id: "abc123cartid") {
      items { product { name sku } quantity }
      prices { grand_total { value currency } }
      total_quantity
    }
  }
  ```
- For **logged-in customers**, use `customerCart` query instead which automatically finds their active cart:
  ```graphql
  { customerCart { id items { product { name } quantity } } }
  ```
- Always check `user_errors` in the mutation response — it contains errors like "product out of stock" or "requested quantity not available"

---

### Q50: How do you complete a full checkout flow using GraphQL?

- The checkout flow in Magento 2 GraphQL follows these sequential steps:
- **Step 1 — Set shipping address**:
  ```graphql
  mutation {
    setShippingAddressesOnCart(input: {
      cart_id: "abc123"
      shipping_addresses: [{
        address: {
          firstname: "John", lastname: "Doe"
          street: ["123 Main St"], city: "New York"
          region: "NY", postcode: "10001"
          country_code: "US", telephone: "555-1234"
        }
      }]
    }) { cart { shipping_addresses { firstname city } } }
  }
  ```
- **Step 2 — Set shipping method**: `setShippingMethodsOnCart(input: { cart_id: "abc123", shipping_methods: [{ carrier_code: "flatrate", method_code: "flatrate" }] })`
- **Step 3 — Set payment method**: `setPaymentMethodOnCart(input: { cart_id: "abc123", payment_method: { code: "checkmo" } })`
- **Step 4 — Set billing address**: `setBillingAddressOnCart` (similar to shipping address)
- **Step 5 — Place order**:
  ```graphql
  mutation {
    placeOrder(input: { cart_id: "abc123" }) {
      order { order_number }
    }
  }
  ```

---

### Q51: How do you search products with multiple criteria and get aggregations (faceted search)?

- Use the `products` query with `search` and `filter` together for faceted search:
  ```graphql
  {
    products(
      search: "jacket"
      filter: {
        price: { from: "50", to: "200" }
        category_id: { in: ["3", "5"] }
      }
      sort: { price: ASC }
      pageSize: 12
      currentPage: 1
    ) {
      items {
        name
        sku
        price_range {
          minimum_price {
            final_price { value currency }
          }
        }
        image { url label }
      }
      total_count
      page_info { total_pages current_page }
      aggregations {
        attribute_code
        label
        count
        options {
          label
          value
          count
        }
      }
    }
  }
  ```
- `aggregations` returns faceted data — available filters with item counts (like "Color: Red (5), Blue (3)")
- Each aggregation has `attribute_code` (e.g., "color"), `label` (e.g., "Color"), and `options` with value-count pairs
- Frontend uses aggregations to build **layered navigation** (filter sidebar) dynamically
- Combine `search` (keyword) with `filter` (attributes) for precise results — search looks in name/description, filters match exact attributes

---

### Q52: How do you use GraphQL Variables with Postman?

- In Postman, create a new POST request to `https://your-domain.com/graphql`
- Go to **Body** tab > select **raw** > select **JSON** from dropdown
- Write the query with variables and pass variables separately:
  ```json
  {
    "query": "query GetProducts($search: String, $pageSize: Int, $currentPage: Int) { products(search: $search, pageSize: $pageSize, currentPage: $currentPage) { items { name sku } total_count page_info { total_pages } } }",
    "variables": {
      "search": "bag",
      "pageSize": 5,
      "currentPage": 1
    }
  }
  ```
- For mutations with variables:
  ```json
  {
    "query": "mutation CreateFaq($input: CreateFaqInput!) { createFaq(input: $input) { faq { faq_id title } message } }",
    "variables": {
      "input": {
        "title": "New FAQ",
        "question": "How to use variables?",
        "answer": "Pass them as a separate JSON object.",
        "category": "general"
      }
    }
  }
  ```
- Variables make queries **reusable** — you can save the query template in Postman collection and change only the variables for different test cases
- You can use **Postman environment variables** (`{{base_url}}`, `{{auth_token}}`) to manage different environments (dev, staging, prod)

---

### Q53: How do you use cURL to test GraphQL queries from the command line?

- **Basic query**:
  ```bash
  curl -X POST http://your-domain.com/graphql \
    -H "Content-Type: application/json" \
    -d '{"query": "{ products(search: \"bag\") { items { name sku } total_count } }"}'
  ```
- **Query with variables**:
  ```bash
  curl -X POST http://your-domain.com/graphql \
    -H "Content-Type: application/json" \
    -d '{"query": "query($id: Int!) { getFaq(id: $id) { title question answer } }", "variables": {"id": 1}}'
  ```
- **Mutation**:
  ```bash
  curl -X POST http://your-domain.com/graphql \
    -H "Content-Type: application/json" \
    -d '{"query": "mutation { createFaq(input: {title: \"Test\", question: \"Q?\", answer: \"A.\", category: general}) { faq { faq_id title } message } }"}'
  ```
- **With authentication header**:
  ```bash
  curl -X POST http://your-domain.com/graphql \
    -H "Content-Type: application/json" \
    -H "Authorization: Bearer YOUR_TOKEN_HERE" \
    -d '{"query": "{ customer { firstname lastname email } }"}'
  ```
- Pipe the output to `jq` for formatted JSON: `curl ... | jq .`
- Use `-s` flag for silent mode (hide progress bar): `curl -s -X POST ...`

---

### Q54: How do you fetch categories and their products using GraphQL?

- **Get category tree** (all categories with hierarchy):
  ```graphql
  {
    categories {
      items {
        id
        name
        url_path
        children_count
        children {
          id
          name
          url_path
          children {
            id
            name
          }
        }
      }
    }
  }
  ```
- **Get a specific category with its products**:
  ```graphql
  {
    categories(filters: { ids: { eq: "5" } }) {
      items {
        id
        name
        description
        product_count
        products(pageSize: 10, sort: { name: ASC }) {
          items {
            name
            sku
            price_range {
              minimum_price { final_price { value currency } }
            }
            image { url }
          }
          total_count
        }
      }
    }
  }
  ```
- **Get category by URL key**:
  ```graphql
  {
    categories(filters: { url_key: { eq: "men" } }) {
      items { id name product_count }
    }
  }
  ```
- Use `children_count` to check if a category has subcategories before requesting `children`
- The `products` field inside a category supports its own `filter`, `sort`, `pageSize`, and `currentPage` arguments

---

### Q55: How do you handle GraphQL in Magento 2 PWA (Progressive Web App)?

- Magento PWA Studio (Venia) uses **Apollo Client** — a JavaScript GraphQL client that manages queries, caching, and state management
- Apollo Client provides React hooks: `useQuery()` for queries, `useMutation()` for mutations, and `useLazyQuery()` for on-demand queries
- Example using Apollo in React:
  ```javascript
  import { useQuery, gql } from '@apollo/client';

  const GET_FAQ = gql`
    query GetFaq($id: Int!) {
      getFaq(id: $id) { title question answer }
    }
  `;

  function FaqComponent({ faqId }) {
    const { loading, error, data } = useQuery(GET_FAQ, { variables: { id: faqId } });
    if (loading) return <p>Loading...</p>;
    if (error) return <p>Error: {error.message}</p>;
    return <div><h2>{data.getFaq.title}</h2><p>{data.getFaq.answer}</p></div>;
  }
  ```
- Apollo Client provides **automatic caching** using `__typename` and `id` fields — subsequent requests for the same data are served from cache
- For **authenticated operations**, Apollo Client uses an `authLink` that automatically attaches the `Authorization: Bearer` header to every request

---

### Q56: What are the key differences between Magento 2 GraphQL and Magento 2 REST API?

| Feature | GraphQL | REST API |
|---------|---------|----------|
| **Endpoint** | Single `/graphql` | Multiple URLs (`/V1/products`, `/V1/customers`, etc.) |
| **Data fetching** | Client chooses exact fields | Server returns fixed response structure |
| **Multiple resources** | Single request can fetch multiple resources | Requires multiple API calls |
| **HTTP methods** | Always POST | GET, POST, PUT, DELETE |
| **Over-fetching** | No — you get only what you ask for | Yes — you get all fields whether needed or not |
| **Under-fetching** | No — you can request related data in one query | Yes — often need multiple calls for related data |

- REST API is better for **admin integrations**, **ERP systems**, and **server-to-server** communication
- GraphQL is better for **headless frontends**, **mobile apps**, and **PWA** where bandwidth and performance matter
- Magento REST has more **complete coverage** of admin operations; GraphQL focuses on **storefront** operations
- REST supports **XML and JSON** response formats; GraphQL only supports **JSON**
- REST uses **HTTP status codes** for errors (404, 500); GraphQL always returns **200 OK** with errors in the response body

---

### Q57: How do you handle customer registration and login flow using GraphQL?

- **Register a new customer**:
  ```graphql
  mutation {
    createCustomer(input: {
      firstname: "Jane"
      lastname: "Doe"
      email: "jane@example.com"
      password: "Secure@123"
      is_subscribed: true
    }) {
      customer {
        firstname
        lastname
        email
        is_subscribed
      }
    }
  }
  ```
- **Login (generate token)**:
  ```graphql
  mutation {
    generateCustomerToken(email: "jane@example.com", password: "Secure@123") {
      token
    }
  }
  ```
- **Get logged-in customer details** (with Bearer token in header):
  ```graphql
  {
    customer {
      firstname
      lastname
      email
      addresses {
        firstname lastname street city region { region } postcode country_code telephone default_shipping default_billing
      }
      orders(pageSize: 5) {
        items { order_number order_date status grand_total }
        total_count
      }
    }
  }
  ```
- **Revoke token (logout)**: `mutation { revokeCustomerToken { result } }` — invalidates the current token
- **Reset password**: `mutation { requestPasswordResetEmail(email: "jane@example.com") }` — sends a password reset email

---

### Q58: What is the `storeConfig` query and what information does it provide?

- `storeConfig` returns **store-level configuration** values without needing authentication:
  ```graphql
  {
    storeConfig {
      store_name
      store_code
      base_url
      base_currency_code
      default_display_currency_code
      locale
      timezone
      weight_unit
      catalog_default_sort_by
      grid_per_page
      head_shortcut_icon
      copyright
      cms_home_page
      cms_no_route
    }
  }
  ```
- It's commonly used by frontends to **initialize the application** — get store name, currency, locale on first load
- Custom modules can **extend StoreConfig** by adding fields in their `schema.graphqls`: `type StoreConfig { custom_field: String @resolver(class: "...") }`
- Our FAQ module extends StoreConfig with `faq_enabled` and `faq_page_title` fields
- The values come from **Stores > Configuration** in admin — accessed via `ScopeConfigInterface` in the resolver

---

### Q59: How do you write integration tests for GraphQL in Magento 2?

- Create a test class extending `Magento\TestFramework\TestCase\GraphQlAbstract`:
  ```php
  namespace Mage\PracticeGraphql\Test\Integration;

  use Magento\TestFramework\TestCase\GraphQlAbstract;

  class GetFaqTest extends GraphQlAbstract
  {
      public function testGetFaqById()
      {
          $query = <<<QUERY
          {
              getFaq(id: 1) {
                  faq_id
                  title
                  question
                  is_active
              }
          }
          QUERY;

          $response = $this->graphQlQuery($query);
          $this->assertArrayHasKey('getFaq', $response);
          $this->assertEquals(1, $response['getFaq']['faq_id']);
          $this->assertNotEmpty($response['getFaq']['title']);
      }
  }
  ```
- For **mutations**, use `$this->graphQlMutation()`:
  ```php
  public function testCreateFaq()
  {
      $mutation = <<<MUTATION
      mutation {
          createFaq(input: {
              title: "Test FAQ"
              question: "Test?"
              answer: "Yes."
              category: general
          }) { faq { faq_id title } message }
      }
      MUTATION;

      $response = $this->graphQlMutation($mutation);
      $this->assertEquals('Test FAQ', $response['createFaq']['faq']['title']);
  }
  ```
- For **authenticated queries**, pass headers: `$this->graphQlQuery($query, [], '', ['Authorization' => 'Bearer ' . $token])`
- Place test files in `Test/Integration/` directory and run with: `vendor/bin/phpunit -c dev/tests/integration/phpunit.xml app/code/Mage/PracticeGraphql/Test/`
- Use `@magentoDataFixture` annotation to set up test data and `@magentoDbIsolation enabled` to rollback changes after each test

---

### Q60: What are the performance optimization tips for Magento 2 GraphQL?

- **Use `@cache` directive** on all read queries — cached responses skip the resolver execution entirely and return data directly from cache
- **Request only the fields you need** — don't ask for `answer` if you're building a FAQ list page that only shows titles. GraphQL's biggest advantage is avoiding over-fetching
- **Use batch resolving** for nested types to avoid N+1 query problems — fetch all related data in a single database query
- **Enable Varnish caching** for GraphQL — Magento supports full-page cache for GraphQL GET requests (convert POST to GET for cacheable queries)
- **Use pagination** — never fetch all records at once. Use `pageSize` and `currentPage` to load data in chunks
- **Avoid deep nesting** — queries nested more than 3-4 levels deep can be slow. Flatten your type structure where possible
- **Use Redis for session and cache** — GraphQL responses are stored in the cache backend; Redis provides faster read/write than file system
- **Monitor with New Relic or Blackfire** — profile slow resolvers and identify database queries that need indexing
