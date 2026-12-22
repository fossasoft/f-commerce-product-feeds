# Product Feeds for f-commerce

Product feeds for Google Merchant Center (Shopping ads and free listings) and for the catalog of Meta (Facebook and Instagram).

- One address for each language, made from the shop's live prices and stock
- Sale prices and campaigns, with their last day
- Barcodes, brands, categories, more pictures and variants
- Leave out products or whole categories, separately for Google and Meta
- English and Greek

Needs f-commerce 2.8.0 or newer.

## Install

In the admin, open **Extensions > Installer > Add from GitHub** and paste `https://github.com/fossasoft/f-commerce-product-feeds`. Then open **Extensions > Extensions > Feeds**, press **Install** beside Product Feeds and then **Edit**.

Or over SSH, in the shop's folder:

```sh
php fc package github https://github.com/fossasoft/f-commerce-product-feeds
php fc extension install feed product_feed
```

## Set up

1. Turn it on and save. Copy the address of your language.
2. Google: in Merchant Center, add products from a file, choose to enter a link to your file, and paste the Google address.
3. Meta: in Commerce Manager, open your catalog > Data sources > Data feed, choose a scheduled feed and paste the Meta address.
4. Choose the same **Product ID** in the settings of [Google Analytics and Ads](https://github.com/fossasoft/f-commerce-google), [Meta Pixel](https://github.com/fossasoft/f-commerce-meta) and [TikTok Pixel](https://github.com/fossasoft/f-commerce-tiktok).

Add `&currency=USD` to an address for another currency of the shop.

## Good to know

- Products without a picture or without a price are left out, because both services refuse them.
- A barcode with a wrong last digit is left out too. Google refuses the whole product otherwise. Barcodes go in the product's codes as `EAN`, `UPC` or `GTIN`, and the manufacturer's code as `MPN`.
- A file is kept for 30 minutes. Saving the settings makes new ones.
- When the shop shows prices only to customers who sign in, the feeds are off.
- Prices of product options are not in the feed. It has the price that the product page opens with.
- Shipping costs are not in the feed. Set them in Merchant Center.

## Build

`./build.sh` writes `dist/product_feed.fcmod.zip` and its checksum. Raise the version in `package/install.json` for each release.

This extension is made by Fossasoft. Google and Meta did not make it and do not support it.
