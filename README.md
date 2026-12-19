# Community Resources

A WordPress plugin for a searchable directory of community resources: thrift stores, donation centers, recycling drop-offs, repair shops and haulers.

## Content model

**Post type:** `community_resource` (admin menu: *Community Resources*)

| Listing field        | Stored as                           |
|----------------------|-------------------------------------|
| Name                 | Post title                          |
| Description          | Post content                        |
| Logo                 | Featured image                      |
| Address              | Meta `_cr_address`                  |
| Phone                | Meta `_cr_phone`                    |
| Email                | Meta `_cr_email`                    |
| Website              | Meta `_cr_website`                  |
| Hours                | Meta `_cr_hours`                    |
| Items not accepted   | Meta `_cr_not_accepted` (comma list; a search for one of these hides the listing) |
| Check note           | Meta `_cr_check_note` (highlighted on the card) |

**Taxonomies** (all editable under *Community Resources*; default terms are created on activation and never overwritten):

| Taxonomy            | Admin label | Default terms | Term meta |
|---------------------|-------------|---------------|-----------|
| `resource_service`  | Services    | Donate, Shop, Recycle & dispose, Repair, Haul & move | — |
| `resource_category` | Item Types  | Furniture, Appliances, Building materials, Clothing, Kids & baby, … (22) | `cr_keywords`: search words, e.g. “couch sofa recliner” |
| `resource_feature`  | Features    | Tax-deductible receipt, Donation pickup, Delivery available, Consignment, Buys used items, Nonprofit | `cr_short_label`: card badge text, e.g. “Free pickup” |

All fields, terms and term meta are exposed in the REST API.

## Directory shortcode

```
[community_resources]
[community_resources heading="Where to donate furniture" category="furniture,appliances"]
```

| Attribute  | Default            | Description                                   |
|------------|--------------------|-----------------------------------------------|
| `heading`  | from Settings      | Heading above the search box                  |
| `intro`    | from Settings      | Intro text                                    |
| `category` | (all)              | Comma-separated item type slugs to limit listings |

The directory has a search box (matched against names, descriptions and item-type keywords), service tabs, “must offer” feature filters, and item-type filters. Listings with the *Tax-deductible receipt* feature sort first.

*Community Resources → Settings* controls the heading, intro, “add or update your listing” form link, footer text and popular-search buttons.

Single listing pages show the description followed by the listing details.

## AI assistant access (Abilities API / MCP)

The plugin registers WordPress abilities (WordPress 6.9+ or the Abilities API plugin), which the MCP Adapter exposes as tools:

| Ability | What it does |
|---|---|
| `community-resources/list-terms` | Valid slugs for services, item types and features |
| `community-resources/list-resources` | List or search listings (filters: search, status, service, item_type, feature) |
| `community-resources/get-resource` | One listing by ID |
| `community-resources/create-resource` | Create a listing; draft unless `status` is `publish`; refuses duplicate titles |
| `community-resources/update-resource` | Change only the fields given |

Abilities run as the connected user and need the `edit_posts` capability (`publish_posts` to publish). Unknown term slugs are rejected rather than created. To hide the abilities from MCP: `add_filter( 'cr_abilities_mcp_public', '__return_false' );`
