# Mage_PracticeGraphql

A Magento 2 FAQ module with full GraphQL support for learning and practice purposes.

## Features

- Custom FAQ model with database table
- Admin grid and form for managing FAQs
- Full GraphQL API with Queries and Mutations
- Enum-based category validation
- Pagination, filtering, and sorting support
- Cache identity for GraphQL query caching

## Installation

1. Place the module in `app/code/Mage/PracticeGraphql/`
2. Run the following commands:

```bash
bin/magento module:enable Mage_PracticeGraphql
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento cache:flush
```

3. (Optional) Import sample data:

```bash
mysql -u root -p your_database_name < app/code/Mage/PracticeGraphql/Setup/Data/faq_sample_data.sql
```

## Database Table

Table name: `mage_practicegraphql_faq`

| Column     | Type      | Description        |
|------------|-----------|--------------------|
| faq_id     | int       | Primary key        |
| title      | text      | FAQ title          |
| question   | text      | FAQ question       |
| answer     | text      | FAQ answer         |
| category   | varchar   | FAQ category       |
| sort_order | int       | Display order      |
| is_active  | smallint  | Active status (0/1)|

## GraphQL API

- [Docs/schemas-and-types.md](Docs/schemas-and-types.md) — Learn all GraphQL schema concepts (Types, Enums, Interfaces, Unions, Input Types, Directives, etc.)
- [Docs/graphql-api-guide.md](Docs/graphql-api-guide.md) — Complete API guide with query/mutation examples, aliases, fragments, variables, and directives
- [Docs/interview-questions.md](Docs/interview-questions.md) — 60 Magento 2 GraphQL interview questions & answers (Beginner to Advanced + Practical)

## Reference Links

- [Learn GraphQL](https://graphql.org/learn/) — Official GraphQL documentation and tutorials
- [GraphQL Overview (Adobe Commerce)](https://developer.adobe.com/commerce/webapi/graphql/) — Magento 2 GraphQL developer guide by Adobe
- [List of GraphQL Queries and Mutations for Magento 2](https://devhooks.in/blog/list-of-graphql-queries-and-mutations-for-magento2) — Complete list of all Magento 2 GraphQL queries and mutations
