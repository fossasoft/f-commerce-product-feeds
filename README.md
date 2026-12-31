<p align="center">
  <picture>
    <source media="(prefers-reduced-motion: reduce) and (prefers-color-scheme: dark)" srcset=".github/assets/loop-dark-still.webp">
    <source media="(prefers-reduced-motion: reduce)" srcset=".github/assets/loop-light-still.webp">
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/loop-dark.webp">
    <img src=".github/assets/loop-light.webp" alt="Looping 3D animation: one shop sends its products along two belts" width="480">
  </picture>
</p>

<h1 align="center">Product Feeds for f-commerce</h1>

<p align="center">Your products in Google Shopping, on Facebook and on Instagram, from one place.</p>

<p align="center">
  <a href="https://github.com/fossasoft/f-commerce-product-feeds/releases/latest"><img src="https://img.shields.io/github/v/release/fossasoft/f-commerce-product-feeds?style=flat-square&label=release&color=171717&labelColor=52525b" alt="Latest release"></a>
  <a href="https://f-commerce.io"><img src="https://img.shields.io/badge/f--commerce-2.8.0%20or%20newer-171717?style=flat-square&labelColor=52525b" alt="f-commerce: 2.8.0 or newer"></a>
  <a href="LICENSE.md"><img src="https://img.shields.io/badge/licence-GPL--3.0-171717?style=flat-square&labelColor=52525b" alt="licence: GPL-3.0"></a>
</p>

<p align="center">
  <a href="https://f-commerce.io">f-commerce.io</a> ·
  <a href="https://docs.f-commerce.io/extensions">Documentation</a> ·
  <a href="https://github.com/fossasoft/f-commerce-product-feeds/releases/latest">Download</a> ·
  <a href="https://github.com/fossasoft/f-commerce-product-feeds/issues">Report a problem</a> ·
  <a href="https://fossasoft.com">Fossasoft</a>
</p>

```sh
php fc package github https://github.com/fossasoft/f-commerce-product-feeds
php fc extension install feed product_feed
```

## What it does

| | |
|---|---|
| **Two services** | Google Merchant Center (Shopping ads and free listings) and the catalog of Meta (Facebook and Instagram) |
| **Live prices and stock** | One address for each language, made from the shop as it is now |
| **Sales** | Sale prices and campaigns, with their last day |
| **Details** | Barcodes, brands, categories, more pictures and variants |
| **Price per unit** | What is in the package, so that Google shows the price per kilo, litre or metre. Needs f-commerce 3.1 |
| **Leave out** | Products or whole categories, separately for Google and Meta |
| **Languages** | English and Greek |

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/settings-dark.webp">
    <img src=".github/assets/settings-light.webp" alt="The settings page of Product Feeds in the f-commerce admin" width="760">
  </picture>
</p>

## How it works

1. The shop makes a file for each service and language, and keeps it for 30 minutes.
2. Google and Meta read it from its address, on the schedule you choose there.
3. Prices, stock and campaigns follow by themselves.

## What you need

- f-commerce 2.8.0 or newer
- A Google Merchant Center account, a Meta Commerce Manager catalog, or both

## Install

**In the admin**

1. Open **Extensions > Installer > Add from GitHub** and paste:

   ```text
   https://github.com/fossasoft/f-commerce-product-feeds
   ```

2. Open **Extensions > Extensions > Feeds**, press **Install** beside Product Feeds and then **Edit**.

**Over SSH**, in the shop's folder, run the commands at the top of this page.

**From a file:** download `product_feed.fcmod.zip` from the [latest release](https://github.com/fossasoft/f-commerce-product-feeds/releases/latest) and upload it in **Extensions > Installer**. Keep the file name: it is the extension's code.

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

## Update

**Extensions > Installer > Check** looks for a new release here, then press **Update**. Your settings stay. To update by itself, turn on **Automatic updates** for the package and schedule this from the shop's folder:

```sh
php fc package auto-update
```

## Remove

Uninstall it in Extensions > Feeds, then in Extensions > Installer. Remove the feed at Google and Meta too.

## For developers

`./build.sh` writes `dist/product_feed.fcmod.zip` and its checksum. Raise the version in `package/install.json` for each release.

How extensions are made: [docs.f-commerce.io/extensions](https://docs.f-commerce.io/extensions).

## More for your shop

| | |
|---|---|
| Payments | [Piraeus Bank](https://github.com/fossasoft/f-commerce-piraeus-bank) · [myPOS](https://github.com/fossasoft/f-commerce-mypos) |
| Couriers | [ACS Courier](https://github.com/fossasoft/f-commerce-acs-courier) · [ELTA Courier](https://github.com/fossasoft/f-commerce-elta-courier) |
| Marketplaces and feeds | [Skroutz](https://github.com/fossasoft/f-commerce-skroutz) · [BestPrice](https://github.com/fossasoft/f-commerce-bestprice) |
| Analytics and ads | [Google Analytics and Ads](https://github.com/fossasoft/f-commerce-google) · [Meta Pixel](https://github.com/fossasoft/f-commerce-meta) · [TikTok Pixel](https://github.com/fossasoft/f-commerce-tiktok) |
| Search | [Smart Search](https://github.com/fossasoft/f-commerce-smart-search) |
| Alerts | [Telegram Alerts](https://github.com/fossasoft/f-commerce-telegram) |
| Languages | [Greek language pack](https://github.com/fossasoft/f-commerce-greek) |

The extensions that come with the shop are in the [catalog](https://f-commerce.io/marketplace).

## Licence

[GNU GPL version 3](LICENSE.md). This extension is made by Fossasoft. Google and Meta did not make it and do not support it.

---

<p align="center">
  Made by <a href="https://fossasoft.com">Fossasoft</a> for <a href="https://f-commerce.io">f-commerce</a>, the free, open source shop you host yourself.<br>
  <a href="https://github.com/fossasoft/f-commerce">Source code</a> · <a href="https://docs.f-commerce.io">Documentation</a> · <a href="https://demo.f-commerce.io">Live demo</a> · <a href="https://discord.gg/4hR8AMYH6">Discord</a>
</p>
