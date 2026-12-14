# API reference

`UpturnStudio_Promotions` adds gift promotions to Magento cart price rules: buy X, get Y free, at a percentage off,
or at a fixed price. Shoppers either get the gifts automatically or choose from a list. This document covers what
a headless storefront needs: the GraphQL schema, the REST routes, the data each returns, how the cart behaves, and
the errors you can get back.

- [Concepts](#concepts)
- [Recommended storefront flow](#recommended-storefront-flow)
- [GraphQL](#graphql)
- [REST](#rest)
- [Data reference](#data-reference)
- [Cart behaviour](#cart-behaviour)
- [Errors](#errors)
- [Admin API: managing promotions](#admin-api-managing-promotions)
- [Limits](#limits)

---

## Concepts

| Term | Meaning |
|---|---|
| **Promotion** | A cart price rule whose **Apply** action is one of the gift actions. Identified by `rule_id`. |
| **X** (the trigger) | The rule's **Conditions**: a combination of products, spend in a category, spend on products with an attribute value, or anything else a cart rule condition can express. |
| **Y** (the gifts) | The rule's gift products: a list of SKUs, each with a quantity. |
| **Gift line** | A cart line the module added as a gift. It is always a separate line, even when the shopper also bought the same product at full price. |
| **Action** | How gifts are priced: `free`, `percent` (`value`% off) or `fixed_price` (`value` per unit). |
| **Selection mode** | `all`: every gift is added automatically. `single`: the shopper picks one gift (radio). `multiple`: the shopper picks up to `max_choices` gifts (checkboxes). |
| **Status** | Where the promotion stands on this cart: `applied`, `awaiting_choice` or `declined`. |

A cart only lists promotions it **currently qualifies for**. When the cart stops qualifying (an item is removed,
a coupon is removed, or the spend drops), the promotion disappears from the list and its gift lines are removed.

---

## Recommended storefront flow

1. **Add to cart** with your normal call. Ask for the promotion data in the same request:
   - GraphQL: `addProductsToCart { cart { available_promotions … } }`
   - REST: read `extension_attributes.upturn_available_promotions` on the `POST …/items` response.
2. **Compare** the list with the one you held before the add, to spot new offers:
   - `status: applied` with `selection_mode: all`: the gifts are already in the cart. Show a "Free gift added"
     message and refresh the cart lines.
   - `status: awaiting_choice`: open a gift picker. Use radio buttons for `single` and checkboxes limited to
     `max_choices` for `multiple`. Show `original_price` struck through next to `promo_price`, and disable
     options where `is_salable` is false.
3. **Choose:**
   - GraphQL: `selectCartPromotionGifts`
   - REST: `POST …/promotions/:ruleId/gifts`

   This replaces any earlier choice, so the same call works to change the selection.
4. **No thanks:**
   - GraphQL: `declineCartPromotion`
   - REST: `DELETE …/promotions/:ruleId`

   The promotion stays in the list as `declined`, so you can offer it again later. Choosing gifts brings it back.
5. **Render gift lines** from `CartItemInterface.promotion` (GraphQL) or `extension_attributes.upturn_promotion`
   (REST):
   - Label the line with the promotion's `label`.
   - Hide or disable the quantity input; the module resets any quantity change.
   - Let the shopper remove the line. Removing it declines the promotion.
6. **Show the price** from the cart's normal price fields. A gift line has its full `row_total` plus a discount of
   the same size (free) or part of it (percent or fixed price), so cart and order totals already include the
   saving.

---

## GraphQL

Endpoint: `POST /graphql`. All promotion data is per cart and uncached (`@cache(cacheable: false)`).

Every cart argument is a **masked cart ID**, the same one used by `addProductsToCart`.
- **Guest carts:** must be called without a customer token.
- **Customer carts:** need that customer's bearer token.

Ownership is checked the same way as core cart mutations (`GetCartForUser`).

### Extended core types

```graphql
type Cart {
  available_promotions: [CartPromotion!]!   # gift promotions the cart qualifies for, in rule priority order
}

interface CartItemInterface {
  promotion: CartItemPromotion              # set on gift lines; null for normal lines
}
```

`available_promotions` is on `Cart`, so it is available in **every** response that returns a cart:
- `cart` and `customerCart`
- `addProductsToCart`, `updateCartItems` and `removeItemFromCart`
- `applyCouponToCart`, `setShippingAddressesOnCart`, and the rest

You don't need a separate query after an add.

### Mutations

#### `selectCartPromotionGifts(input: SelectCartPromotionGiftsInput!): SelectCartPromotionGiftsOutput`

Chooses the gifts of a promotion and replaces any earlier choice:
- SKUs no longer chosen are removed.
- Newly chosen SKUs are added at the rule's configured quantity.
- Any decline is cleared.

The call works in every selection mode. In `all` mode you can use it to re-add gifts the shopper removed.

```graphql
input SelectCartPromotionGiftsInput {
  cart_id: String!    # masked cart ID
  rule_id: Int!       # CartPromotion.rule_id
  skus: [String!]!    # SKUs from CartPromotion.options
}

type SelectCartPromotionGiftsOutput {
  cart: Cart!
}
```

Validation, in this order. Every failure is a `graphql-input` error unless noted:

| Check | Error message |
|---|---|
| `cart_id` and `rule_id` given | `Required parameters "cart_id" and "rule_id" are missing.` |
| The cart qualifies for the promotion now | `The cart does not qualify for promotion 7.` (`graphql-no-such-entity`) |
| Every SKU is one of the promotion's gifts | `"24-MB01" is not a gift of this promotion.` |
| At least one SKU | `Choose at least one gift.` |
| No more SKUs than allowed (1 for `single`, `max_choices` for `multiple`, all gifts for `all`) | `Choose no more than 2 gift(s).` |
| Each new gift can be added (in stock, enabled) | `Gift "24-UG03" is not available.` |

Duplicate SKUs in `skus` are ignored. If any check fails, the cart is left unchanged.

#### `declineCartPromotion(input: DeclineCartPromotionInput!): DeclineCartPromotionOutput`

Removes all of the promotion's gift lines and records the decline, so `all`-mode gifts are not added back. The
promotion stays in `available_promotions` with `status: DECLINED` for as long as the cart qualifies.

The cart must qualify for the promotion now. Otherwise the call fails with `graphql-no-such-entity` (`The cart
does not qualify for promotion 99.`) and nothing is recorded. Declining twice is not an error.

```graphql
input DeclineCartPromotionInput {
  cart_id: String!
  rule_id: Int!
}

type DeclineCartPromotionOutput {
  cart: Cart!
}
```

### Types

```graphql
type CartPromotion {
  rule_id: Int!
  label: String!                              # store label of the rule, falling back to its name
  status: CartPromotionStatus!
  action: CartPromotionAction!
  value: Float!                               # PERCENT: percent off. FIXED_PRICE: unit price. FREE: 0
  selection_mode: CartPromotionSelectionMode!
  max_choices: Int                            # SINGLE: 1. MULTIPLE: the limit. ALL: null
  options: [CartPromotionGiftOption!]!        # in the rule's gift order
}

type CartPromotionGiftOption {
  sku: String!
  name: String!
  quantity: Float!                            # quantity the shopper receives
  original_price: Money!                      # unit price before the promotion, cart currency, excl. tax
  promo_price: Money!                         # unit price after the promotion
  is_salable: Boolean!
  is_selected: Boolean!                       # a gift line for this SKU is in the cart
  image_url: String                           # small image (falls back to base image); null when none
}

type CartItemPromotion {
  rule_id: Int!
  label: String!
  original_price: Money!                      # the line's unit price before the discount
}

enum CartPromotionStatus     { APPLIED AWAITING_CHOICE DECLINED }
enum CartPromotionAction     { FREE PERCENT FIXED_PRICE }
enum CartPromotionSelectionMode { ALL SINGLE MULTIPLE }
```

### Examples

**Add to cart and read offers in one request**

```graphql
mutation AddToCart($cartId: String!) {
  addProductsToCart(cartId: $cartId, cartItems: [{ sku: "24-MB04", quantity: 1 }]) {
    cart {
      available_promotions {
        rule_id
        label
        status
        action
        value
        selection_mode
        max_choices
        options {
          sku
          name
          quantity
          is_selected
          is_salable
          image_url
          original_price { value currency }
          promo_price { value currency }
        }
      }
      itemsV2 {
        items {
          uid
          quantity
          product { sku name }
          prices { row_total { value } total_item_discount { value } }
          promotion { rule_id label original_price { value currency } }
        }
      }
      prices { grand_total { value currency } }
    }
    user_errors { code message }
  }
}
```

Response (trimmed). The cart has now qualified for two promotions: an automatic free gift that's already in the
cart, and a choice of one gift at 50% off:

```json
{
  "data": {
    "addProductsToCart": {
      "cart": {
        "available_promotions": [
          {
            "rule_id": 5,
            "label": "Free water bottle with any two bags",
            "status": "APPLIED",
            "action": "FREE",
            "value": 0,
            "selection_mode": "ALL",
            "max_choices": null,
            "options": [
              {
                "sku": "24-UG06", "name": "Affirm Water Bottle", "quantity": 1,
                "is_selected": true, "is_salable": true,
                "image_url": "https://example.test/media/catalog/product/u/g/ug06-bk-0.jpg",
                "original_price": { "value": 7, "currency": "USD" },
                "promo_price": { "value": 0, "currency": "USD" }
              }
            ]
          },
          {
            "rule_id": 6,
            "label": "Spend $60 on bags: half-price band",
            "status": "AWAITING_CHOICE",
            "action": "PERCENT",
            "value": 50,
            "selection_mode": "SINGLE",
            "max_choices": 1,
            "options": [
              {
                "sku": "24-UG01", "name": "Quest Lumaflex Band", "quantity": 1,
                "is_selected": false, "is_salable": true, "image_url": null,
                "original_price": { "value": 19, "currency": "USD" },
                "promo_price": { "value": 9.5, "currency": "USD" }
              },
              {
                "sku": "24-UG02", "name": "Pursuit Lumaflex Tone Band", "quantity": 1,
                "is_selected": false, "is_salable": true, "image_url": null,
                "original_price": { "value": 16, "currency": "USD" },
                "promo_price": { "value": 8, "currency": "USD" }
              }
            ]
          }
        ],
        "itemsV2": {
          "items": [
            { "uid": "OTc=", "quantity": 1, "product": { "sku": "24-MB01" },
              "prices": { "row_total": { "value": 34 }, "total_item_discount": { "value": 0 } }, "promotion": null },
            { "uid": "OTg=", "quantity": 1, "product": { "sku": "24-MB04" },
              "prices": { "row_total": { "value": 32 }, "total_item_discount": { "value": 0 } }, "promotion": null },
            { "uid": "OTk=", "quantity": 1, "product": { "sku": "24-UG06" },
              "prices": { "row_total": { "value": 7 }, "total_item_discount": { "value": 7 } },
              "promotion": { "rule_id": 5, "label": "Free water bottle with any two bags",
                             "original_price": { "value": 7, "currency": "USD" } } }
          ]
        },
        "prices": { "grand_total": { "value": 66, "currency": "USD" } }
      },
      "user_errors": []
    }
  }
}
```

**Choose a gift**

```graphql
mutation {
  selectCartPromotionGifts(input: { cart_id: "FyDHIsKMhtfcH6I593umC2X3tikfYzb7", rule_id: 6, skus: ["24-UG01"] }) {
    cart {
      available_promotions { rule_id status options { sku is_selected } }
      prices { grand_total { value } }
    }
  }
}
```

Rule 6 is now `APPLIED`, 24-UG01 has `is_selected: true`, and the grand total rises by 9.50.

**Choose several gifts** (`multiple` mode, `max_choices: 2`)

```graphql
mutation {
  selectCartPromotionGifts(input: { cart_id: "…", rule_id: 7, skus: ["24-UG04", "24-UG05"] }) {
    cart { itemsV2 { items { product { sku } quantity promotion { rule_id } } } }
  }
}
```

**Change the choice:** send the full new list. Lines not in it are removed.

**Decline**

```graphql
mutation {
  declineCartPromotion(input: { cart_id: "…", rule_id: 5 }) {
    cart { available_promotions { rule_id status } }
  }
}
```

---

## REST

Base path: `/rest/<store_code>/V1` (for example `/rest/default/V1`).
- **Customer routes** need a customer bearer token. They always act on the customer's active cart; the cart ID is
  taken from the token and can't be overridden.
- **Guest routes** take the masked cart ID returned by `POST /V1/guest-carts`, and need no token.

Field names in REST are snake_case, and enum values are **lowercase** (`applied`, `free`, `single`). In GraphQL
they are uppercase.

### Routes

| Method | Customer | Guest | Service method |
|---|---|---|---|
| `GET` | `/V1/carts/mine/promotions` | `/V1/guest-carts/:cartId/promotions` | `getList` |
| `POST` | `/V1/carts/mine/promotions/:ruleId/gifts` | `/V1/guest-carts/:cartId/promotions/:ruleId/gifts` | `selectGifts` |
| `DELETE` | `/V1/carts/mine/promotions/:ruleId` | `/V1/guest-carts/:cartId/promotions/:ruleId` | `decline` |

All three return the cart's promotions afterwards as an array of [`CartPromotion`](#cartpromotion).

- **Services:** `UpturnStudio\Promotions\Api\PromotionManagementInterface` (cart ID) and
  `GuestPromotionManagementInterface` (masked cart ID).
- **ACL:** `self` for customer routes, `anonymous` for guest routes.

#### `GET …/promotions`

Lists the promotions the cart qualifies for, in rule priority order.

```http
GET /rest/default/V1/guest-carts/3ICkR3ZYKdktiBS6Ie18D5wgVvgErYbj/promotions
```

```json
[
  {
    "rule_id": 5,
    "label": "Free water bottle with any two bags",
    "status": "applied",
    "action": "free",
    "value": 0,
    "selection_mode": "all",
    "max_choices": null,
    "options": [
      {
        "sku": "24-UG06",
        "name": "Affirm Water Bottle",
        "qty": 1,
        "original_price": 7,
        "promo_price": 0,
        "is_salable": true,
        "is_selected": true,
        "image_url": "https://example.test/media/catalog/product/u/g/ug06-bk-0.jpg"
      }
    ]
  },
  {
    "rule_id": 6,
    "label": "Spend $60 on bags: half-price band",
    "status": "awaiting_choice",
    "action": "percent",
    "value": 50,
    "selection_mode": "single",
    "max_choices": 1,
    "options": [
      { "sku": "24-UG01", "name": "Quest Lumaflex Band", "qty": 1, "original_price": 19, "promo_price": 9.5,
        "is_salable": true, "is_selected": false, "image_url": null },
      { "sku": "24-UG02", "name": "Pursuit Lumaflex Tone Band", "qty": 1, "original_price": 16, "promo_price": 8,
        "is_salable": true, "is_selected": false, "image_url": null }
    ]
  }
]
```

Prices are plain numbers in the cart's currency. In REST the gift quantity field is `qty`; in GraphQL it is
`quantity`.

#### `POST …/promotions/:ruleId/gifts`

Chooses gifts and replaces any earlier choice. The validation is the same as for
[`selectCartPromotionGifts`](#selectcartpromotiongiftsinput-selectcartpromotiongiftsinput-selectcartpromotiongiftsoutput).

```http
POST /rest/default/V1/carts/mine/promotions/6/gifts
Authorization: Bearer <customer token>
Content-Type: application/json

{ "skus": ["24-UG02"] }
```

Response: the updated `CartPromotion[]`. Rule 6 now has `status: "applied"` and 24-UG02 has `is_selected: true`.

#### `DELETE …/promotions/:ruleId`

Declines the promotion and removes its gift lines. Returns `404` if the cart doesn't qualify for it.

```http
DELETE /rest/default/V1/guest-carts/3ICkR3ZYKdktiBS6Ie18D5wgVvgErYbj/promotions/6
```

```json
[
  { "rule_id": 5, "status": "applied", "…": "…" },
  { "rule_id": 6, "status": "declined", "…": "…" }
]
```

### Promotion data on core cart responses

These extension attributes are only added to REST responses.

| Core response | Added field | Type |
|---|---|---|
| `POST`/`PUT /V1/carts/mine/items[/:itemId]`, `POST`/`PUT /V1/guest-carts/:cartId/items[/:itemId]` | `extension_attributes.upturn_available_promotions` | `CartPromotion[]` for the whole cart, after the add or update |
| The same responses, when the returned line is a gift | `extension_attributes.upturn_promotion` | `PromoItem` |
| `GET /V1/carts/mine/items`, `GET /V1/guest-carts/:cartId/items` | `extension_attributes.upturn_promotion` on each gift line | `PromoItem` |
| `GET /V1/carts/mine`, `GET /V1/guest-carts/:cartId` | `extension_attributes.upturn_promotions`; `items[].extension_attributes.upturn_promotion` on gift lines | `CartPromotion[]`, `PromoItem` |
| `GET /V1/carts/mine/totals`, `GET /V1/guest-carts/:cartId/totals` | `extension_attributes.upturn_promotions` | `CartPromotion[]` |

**Add to cart (guest)**

```http
POST /rest/default/V1/guest-carts/3ICkR3ZYKdktiBS6Ie18D5wgVvgErYbj/items
Content-Type: application/json

{ "cartItem": { "sku": "24-MB04", "qty": 1, "quote_id": "3ICkR3ZYKdktiBS6Ie18D5wgVvgErYbj" } }
```

```json
{
  "item_id": 111,
  "sku": "24-MB04",
  "qty": 1,
  "name": "Strive Shoulder Pack",
  "price": 32,
  "product_type": "simple",
  "quote_id": "88",
  "extension_attributes": {
    "upturn_available_promotions": [
      { "rule_id": 5, "status": "applied", "action": "free", "selection_mode": "all", "options": [ "…" ] },
      { "rule_id": 6, "status": "awaiting_choice", "action": "percent", "value": 50,
        "selection_mode": "single", "max_choices": 1, "options": [ "…" ] }
    ]
  }
}
```

**List items:** gift lines are flagged.

```json
[
  { "item_id": 110, "sku": "24-MB01", "qty": 1, "price": 34 },
  { "item_id": 111, "sku": "24-MB04", "qty": 1, "price": 32 },
  {
    "item_id": 112, "sku": "24-UG06", "qty": 1, "price": 7,
    "extension_attributes": {
      "upturn_promotion": { "rule_id": 5, "label": "Free water bottle with any two bags", "original_price": 7 }
    }
  }
]
```

**Totals:** gift discounts are part of the normal discount.

```json
{
  "subtotal": 121,
  "discount_amount": -15,
  "grand_total": 106,
  "items": [
    { "name": "Affirm Water Bottle", "row_total": 7, "discount_amount": 7 },
    { "name": "Pursuit Lumaflex Tone Band", "row_total": 16, "discount_amount": 8 }
  ],
  "extension_attributes": { "upturn_promotions": [ "…" ] }
}
```

---

## Data reference

### CartPromotion

| Field | Type | Notes |
|---|---|---|
| `rule_id` | int | Cart price rule ID. Pass it to the select and decline calls. |
| `label` | string | The rule's label for the cart's store, then the default label, then the rule name. |
| `status` | `applied` \| `awaiting_choice` \| `declined` | See [Status](#status). |
| `action` | `free` \| `percent` \| `fixed_price` | How gifts are priced. |
| `value` | float | `percent`: percent off (0–100). `fixed_price`: unit price in the base currency, as entered on the rule. `free`: always 0. |
| `selection_mode` | `all` \| `single` \| `multiple` | How the shopper gets the gifts. |
| `max_choices` | int \| null | `single`: 1. `multiple`: the rule's limit. `all`: null. |
| `options` | `GiftOption[]` | Every configured gift that still exists in the catalog, in the rule's gift order. A gift SKU that has been deleted is left out. |

### GiftOption

| Field | Type | Notes |
|---|---|---|
| `sku` | string | Pass it in `skus` to choose. |
| `name` | string | Store-level product name. |
| `qty` (REST) / `quantity` (GraphQL) | float | Units the shopper receives. Fixed by the rule. |
| `original_price` | float / Money | Unit price before the promotion, excluding tax, in the cart currency. If the gift is in the cart, it is the line's price; otherwise it is the product's final price (special prices and catalog rules included). |
| `promo_price` | float / Money | Unit price after the promotion. `free`: 0. `percent`: `original_price × (1 − value/100)`. `fixed_price`: the lower of `value` and `original_price`. |
| `is_salable` | bool | False when out of stock or disabled. Such gifts can't be chosen, and `all` mode skips them. |
| `is_selected` | bool | A gift line for this SKU and promotion is in the cart. |
| `image_url` | string \| null | Small image, falling back to the base image. |

### PromoItem (gift line flag)

| Field | Type | Notes |
|---|---|---|
| `rule_id` | int | The promotion that added the line. |
| `label` | string | The promotion label. |
| `original_price` | float / Money | The line's unit price before the discount. |

### Status

| Status | When | Storefront |
|---|---|---|
| `applied` | At least one gift line from this promotion is in the cart. Also shown for an `all` promotion that hasn't been declined but has no lines yet, for example because every gift is out of stock; check `is_selected`. | Show the gifts as added. |
| `awaiting_choice` | `single` or `multiple` promotion, no gift chosen, not declined. | Show the gift picker. |
| `declined` | The shopper removed the gifts or called decline, and hasn't chosen since. | Optionally offer it again. Choosing clears the decline. |

### Pricing and totals

- Gift lines carry their **full price** (`price`, `row_total`), and the promotion is applied as a normal cart
  rule **discount** on the line. So:
  - `total_item_discount` / `discount_amount` on the line equals `qty × (original_price − promo_price)`.
  - The cart's `discounts` / `discount_amount` includes the saving. Its label is the rule's store label, or
    "Discount" when the rule has none.
  - The order keeps the discount and the rule ID (`applied_rule_ids`). The order item has
    `product_options.upturn_promotion = {"rule_id": 5}`.
- Only the gift's own promotion discounts a gift line; other cart rules never do, even rules that apply to every
  item.
- A `fixed_price` above the gift's normal price leaves the line at its normal price, never above it.

---

## Cart behaviour

The module keeps gift lines in step with the cart **after every cart save**. That covers every core way of
changing a cart: GraphQL and REST mutations, the Luma cart, applying a coupon, setting an address, and merging
carts at login. You never need to trigger a refresh yourself.

| Event | What happens |
|---|---|
| The cart starts qualifying for an `all` promotion | Its salable gifts are added at their configured quantity, unless declined. |
| The cart starts qualifying for a `single`/`multiple` promotion | Nothing is added; the promotion is listed as `awaiting_choice`. |
| The cart stops qualifying (an X item is removed, spend drops, the coupon is removed, the rule expires or is disabled) | All of that promotion's gift lines are removed and it leaves the list. Any decline is kept for when the cart qualifies again. |
| The shopper removes a gift line (`removeItemFromCart`, `DELETE …/items/:id`, the cart page) | The promotion is recorded as **declined**. `all`-mode gifts are not added back. |
| The shopper changes a gift line's quantity | It is reset to the configured quantity on the same save. The response already shows the reset quantity. |
| A gift is removed from the rule in the admin | Its gift lines are removed on the cart's next save. |
| The module is disabled (Stores › Configuration › Sales › Gift Promotions) | `available_promotions` is empty and gift lines are removed on the cart's next save. |

Other behaviour to know about:

- **Gifts never count towards X.** A gift line is ignored by every cart rule's product conditions and is
  subtracted from the address subtotal, quantity and weight when gift promotions are checked. A free item in
  "Bags" never helps reach "spend $60 on Bags".
- **Gift lines never merge with paid lines.** Buying 24-UG01 at full price and getting 24-UG01 as a gift gives two
  lines.
- **One reward per promotion per cart.** Gift quantities don't scale with the X quantity.
- **Reads don't change the cart.** The `cart` query and `GET` routes report the promotions; gift lines only
  change when the cart is saved.
- **Priority.** Promotions are listed in rule priority (`sort_order`) order. A cart can hold gifts from several
  promotions at once.
- **Coupons.** A coupon-only gift promotion appears once its coupon is applied, and disappears with its gifts when
  the coupon is removed.

---

## Errors

### GraphQL

Errors use the standard `errors[]` array with `extensions.category`:

| Category | Cause |
|---|---|
| `graphql-input` | Missing `cart_id`/`rule_id`, a SKU that isn't a gift, too many or no SKUs, or a gift that can't be added. |
| `graphql-no-such-entity` | The cart doesn't qualify for the promotion (select or decline), or the cart doesn't exist. |
| `graphql-authorization` | The cart belongs to another customer, or a guest tried to use a customer cart. |

```json
{
  "errors": [
    {
      "message": "Choose no more than 1 gift(s).",
      "extensions": { "category": "graphql-input" },
      "path": ["selectCartPromotionGifts"]
    }
  ],
  "data": { "selectCartPromotionGifts": null }
}
```

### REST

| HTTP | Cause |
|---|---|
| `400` | Validation (`InputException`): a SKU that isn't a gift, too many or no SKUs, or a gift that can't be added. |
| `401` | A customer route was called without a valid customer token. |
| `404` | The cart doesn't qualify for the promotion, the masked cart ID is unknown, or the customer has no active cart. |

The message uses Magento's placeholder format: substitute `parameters` into `%1`, `%2`, and so on.

```json
{ "message": "\"%1\" is not a gift of this promotion.", "parameters": ["NOPE"] }
```

In developer mode a `trace` is included too.

Error messages:

| Message | When |
|---|---|
| `The cart does not qualify for promotion %1.` | Select or decline for a rule that isn't currently eligible for the cart. |
| `"%1" is not a gift of this promotion.` | A SKU isn't in the rule's gift list. |
| `Choose at least one gift.` | `skus` is empty. |
| `Choose no more than %1 gift(s).` | More SKUs than `max_choices` (or 1 for `single`). |
| `Gift "%1" is not available.` | The product is out of stock, disabled or couldn't be added. |

---

## Admin API: managing promotions

Promotions are cart price rules, so they're managed through the core `/V1/salesRules` endpoints with an admin or
integration token (ACL `Magento_SalesRule::quote`). Set `simple_action` to a gift action and send the gift
settings as an extension attribute.

| `simple_action` | `discount_amount` means |
|---|---|
| `upturn_gift_free` | Ignored (use 0). |
| `upturn_gift_percent` | Percent off each gift (0–100). |
| `upturn_gift_fixed_price` | Unit price of each gift, in the base currency. |

```http
POST /rest/V1/salesRules
Authorization: Bearer <admin token>
Content-Type: application/json
```

```json
{
  "rule": {
    "name": "Spend $60 on bags: half-price band",
    "is_active": true,
    "website_ids": [1],
    "customer_group_ids": [0, 1, 2, 3],
    "coupon_type": "NO_COUPON",
    "sort_order": 2,
    "simple_action": "upturn_gift_percent",
    "discount_amount": 50,
    "store_labels": [{ "store_id": 0, "store_label": "Spend $60 on bags: half-price band" }],
    "condition": {
      "condition_type": "Magento\\SalesRule\\Model\\Rule\\Condition\\Combine",
      "aggregator_type": "all",
      "value": "1",
      "conditions": [
        {
          "condition_type": "Magento\\SalesRule\\Model\\Rule\\Condition\\Product\\Subselect",
          "attribute_name": "base_row_total",
          "operator": ">=",
          "value": "60",
          "aggregator_type": "all",
          "conditions": [
            {
              "condition_type": "Magento\\SalesRule\\Model\\Rule\\Condition\\Product",
              "attribute_name": "category_ids",
              "operator": "==",
              "value": "4"
            }
          ]
        }
      ]
    },
    "extension_attributes": {
      "upturn_gift_config": {
        "selection_mode": "single",
        "max_choices": null,
        "gifts": [
          { "sku": "24-UG01", "qty": 1, "sort_order": 0 },
          { "sku": "24-UG02", "qty": 1, "sort_order": 1 }
        ]
      }
    }
  }
}
```

`GET /V1/salesRules/:ruleId` and `GET /V1/salesRules/search` return `extension_attributes.upturn_gift_config` on
gift rules.

### Common X conditions

| X | Condition tree |
|---|---|
| Buy SKU A **and** SKU B | `Combine (all)` → `Product\Found` (sku == A) + `Product\Found` (sku == B) |
| Buy 3 or more from a category | `Product\Subselect` with `attribute_name: qty`, `operator: >=`, `value: 3` → `Product` (`category_ids == 4`) |
| Spend $60 in a category | `Product\Subselect` with `base_row_total >= 60` → `Product` (`category_ids == 4`) |
| Spend $100 on an attribute value | `Product\Subselect` with `base_row_total >= 100` → `Product` (`activity () 11`, where 11 is the option ID; the attribute must have *Use for Promo Rule Conditions* set to Yes) |
| Cart subtotal over $150 | `Address` with `base_subtotal >= 150` (gift lines don't count) |

### `upturn_gift_config` validation

The settings are checked on save. A failing save returns `400` with one of these messages:

| Rule | Message |
|---|---|
| At least one gift | `Add at least one gift product.` |
| `selection_mode` is `all`, `single` or `multiple` | `Gift selection mode "%1" is not valid.` |
| `max_choices` ≥ 1 for `multiple` | `Set how many gifts the shopper can choose.` |
| Each SKU exists | `Gift product "%1" does not exist.` |
| Each SKU is a simple or virtual product | `Gift product "%1" must be a simple or virtual product.` |
| `qty` > 0 | `Gift "%1" needs a quantity above 0.` |

Duplicate SKUs keep the first entry. `max_choices` is only stored for `multiple`.

> Through the REST API the gift settings are saved just after the rule itself. If they fail validation, the
> rule's other changes are already saved but its gift settings are not (a new rule has none; an existing rule
> keeps its previous gifts): fix the payload and `PUT` the rule again. In the admin form, both
> are saved together and a failure saves nothing.

---

## Limits

These are not supported in this version:

- **Repeating rewards:** one reward per promotion per cart; there's no "for every 2 X, get 1 Y".
- **Configurable or bundle products as gifts:** add a specific simple child SKU instead.
- **Discounting a paid line:** a full-price Y line the shopper added themselves is never discounted. Gifts are
  always separate lines.
- **"Spend $10 more to get…" nudges:** only promotions the cart already qualifies for are listed.
- **Luma storefront gift picker:** Luma shows gift lines and their discount, but has no UI to choose gifts.
