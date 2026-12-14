# UpturnStudio_Promotions

Gift promotions for Magento (Mage-OS), built on cart price rules: **buy X, get Y free, at a discount or for a fixed
price**. Gifts can be added automatically or chosen by the shopper, and everything works over GraphQL and REST for
headless storefronts.

- **X is any cart rule condition.** That includes a combination of products, spend in a category, spend on
  products with an attribute value, a cart subtotal, or a coupon.
- **Y is a list of gifts.** They can be added automatically, chosen one at a time (radio), or chosen up to N
  (checkboxes). Each gift is free, a percentage off, or sold at a fixed price.
- **A real Magento discount.** Gifts go into the cart as separate lines, and the saving shows as a normal cart rule
  discount. Orders, invoices, credit memos and reports work as for any other promotion.
- **Made for headless.** The add-to-cart response already tells the storefront which promotions the cart has
  qualified for and which gifts it can choose. No second request is needed.
- **No rule engine to learn.** Coupons, dates, websites, customer groups, priority, usage limits and labels are
  the ones Magento already has.

## Requirements

- Mage-OS 3.x or Magento Open Source 2.4.x. Built and tested on Mage-OS 3.5.0 (Magento 2.4.9)
- PHP 8.2 – 8.5

There are no dependencies beyond Magento's own modules.

## Install

```bash
composer require upturnstudio/module-promotions
bin/magento module:enable UpturnStudio_Promotions
bin/magento setup:upgrade
bin/magento cache:flush
```

In production mode, also run `bin/magento setup:di:compile`. The module adds three tables:
- `upturn_promotions_rule`: gift settings per rule
- `upturn_promotions_rule_gift`: the gift SKUs
- `upturn_promotions_quote_decline`: promotions a shopper has declined

## Create a promotion

Go to **Marketing › Cart Price Rules › Add New Rule**.

1. **Conditions (X).** Use the native conditions:

   | X | Condition |
   |---|---|
   | Buy SKU A and SKU B | Two *Product is found in the cart* conditions (SKU A, SKU B), joined with ALL |
   | Spend £50 in a category | *Product subselection: total amount equals or greater than 50*, for items where *Category is 12* |
   | Spend £50 on an attribute | The same subselection, with an attribute condition in place of the category. The attribute must have *Use for Promo Rule Conditions* set to Yes. |

   Gift lines never count towards X.
2. **Actions › Apply.** Choose one of the gift actions:
   - *Gift products: free*
   - *Gift products: percent off*: **Discount Amount** is the percentage.
   - *Gift products: fixed price*: **Discount Amount** is the unit price.
3. **Gift Products.** Choose how gifts are given:
   - *Add all gifts automatically*
   - *Shopper chooses one gift*
   - *Shopper chooses up to the maximum*

   Then add the gift SKUs and quantities. Gifts must be simple or virtual products.

Promotions can also be created through `/V1/salesRules`, using the `upturn_gift_config` extension attribute. See
the [API reference](docs/api-reference.md#admin-api-managing-promotions).

## Headless storefront

Ask for the promotions in the add-to-cart response:

```graphql
mutation {
  addProductsToCart(cartId: $cartId, cartItems: [{ sku: "24-MB04", quantity: 1 }]) {
    cart {
      available_promotions {
        rule_id label status action value selection_mode max_choices
        options { sku name quantity is_selected is_salable image_url
                  original_price { value currency } promo_price { value currency } }
      }
      itemsV2 { items { uid quantity product { sku } promotion { rule_id label } } }
    }
  }
}
```

Each promotion has a `status`:
- `APPLIED`: its gifts are in the cart.
- `AWAITING_CHOICE`: show a gift picker. Use a radio for `SINGLE` and up to `max_choices` checkboxes for
  `MULTIPLE`.
- `DECLINED`: the shopper turned it down.

To choose gifts or decline:

```graphql
mutation { selectCartPromotionGifts(input: { cart_id: $cartId, rule_id: 6, skus: ["24-UG01"] }) { cart { id } } }
mutation { declineCartPromotion(input: { cart_id: $cartId, rule_id: 6 }) { cart { id } } }
```

REST has the same features, for customers (`/V1/carts/mine/promotions`) and guests
(`/V1/guest-carts/:cartId/promotions`):
- `GET` lists the promotions.
- `POST …/:ruleId/gifts` with `{"skus": [...]}` chooses gifts.
- `DELETE …/:ruleId` declines a promotion.
- The add-item response includes `extension_attributes.upturn_available_promotions`.

## How the cart behaves

- Gift lines are kept up to date after every cart save, however the cart was changed. When the cart stops
  qualifying, its gifts are removed.
- Gift lines are separate from paid lines, even for the same SKU. Only the gift's own promotion discounts them.
- Quantities are fixed: a changed gift quantity is reset.
- A shopper who removes a gift has declined the promotion, so the gift is not added back. Choosing again undoes
  the decline.
- Order items keep the promotion that added them, in `product_options.upturn_promotion.rule_id`.

To turn the module off, set **Stores › Configuration › Sales › Gift Promotions › Enabled** to No. Gift lines are
then removed from carts on their next save.

## Documentation

| Document | What it covers |
| --- | --- |
| [API reference](docs/api-reference.md) | Every GraphQL field and REST route, the data they return, cart behaviour, errors, managing promotions over the admin API |

## Limits

This version does not support:

- **Repeating rewards:** one reward per promotion per cart; there's no "for every 2 X, get 1 Y".
- **Configurable or bundle products as gifts:** use a specific simple child SKU instead.
- **Discounting a paid line:** a full-price Y line the shopper added themselves is never discounted.
- **"Spend £10 more" nudges:** only promotions the cart already qualifies for are listed.
- **A gift picker for the Luma storefront:** Luma shows gift lines and their discounts, but there's no UI to choose
  a gift.

## Development

`phpstan.neon` expects the module at `app/code/UpturnStudio/Promotions`. Run these from the Magento root:

```bash
vendor/bin/phpunit -c dev/tests/unit/phpunit.xml.dist --no-extensions app/code/UpturnStudio/Promotions/Test/Unit
vendor/bin/phpcs --standard=Magento2 app/code/UpturnStudio/Promotions
vendor/bin/phpstan analyse -c app/code/UpturnStudio/Promotions/phpstan.neon
```

`phpstan.neon` also reads `generated/code`, so open a cart page or run `bin/magento setup:di:compile` first. That
generates the extension attribute interfaces phpstan needs.

## Licence

MIT. See [LICENSE](LICENSE).
