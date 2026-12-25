<?php
namespace Fcommerce\Catalog\Controller\Extension\ProductFeed\Feed;
/**
 * Class ProductFeed
 *
 * index.php?route=extension/product_feed/feed/product_feed&feed=google&language=en-gb
 */
class ProductFeed extends \Fcommerce\System\Engine\Controller {
	private const MINUTES = 30;
	/**
	 * What Google calls the units of f-commerce, and the unit of the price. It has none for washes.
	 */
	private const UNITS = ['g' => ['g', 'kg'], 'kg' => ['kg', 'kg'], 'ml' => ['ml', 'l'], 'cl' => ['cl', 'l'], 'l' => ['l', 'l'], 'cm' => ['cm', 'm'], 'm' => ['m', 'm'], 'm2' => ['sqm', 'sqm'], 'm3' => ['cbm', 'cbm'], 'piece' => ['ct', 'ct']];

	/**
	 * Index
	 *
	 * @return ?\Fcommerce\System\Engine\Action
	 */
	public function index(): ?\Fcommerce\System\Engine\Action {
		$feed = (string)($this->request->get['feed'] ?? '');

		if (!$this->config->get('feed_product_feed_status') || !in_array($feed, ['google', 'meta']) || $this->config->get('config_customer_price')) {
			return new \Fcommerce\System\Engine\Action('error/not_found');
		}

		$currency = strtoupper((string)($this->request->get['currency'] ?? ''));

		if (!$this->currency->has($currency)) {
			$currency = (string)$this->config->get('config_currency');
		}

		$file = DIR_CACHE . 'product_feed.' . $feed . '.' . (int)$this->config->get('config_store_id') . '.' . (int)$this->config->get('config_language_id') . '.' . $currency . '.xml';

		if (!is_file($file) || filemtime($file) < time() - self::MINUTES * 60) {
			// A customer who opens the feed may have other prices or taxes, so theirs is not kept for everyone
			$own = $this->customer->isLogged() || isset($this->session->data['shipping_address']) || isset($this->session->data['payment_address']);

			// One at a time: writing the feed of a big shop takes a while
			$lock = fopen($file . '.lock', 'c');
			$free = $lock && flock($lock, LOCK_EX | LOCK_NB);

			if (is_file($file) && ($own || !$free)) {
				$this->output((string)file_get_contents($file));

				return null;
			}

			if (!$free) {
				$this->response->addHeader('HTTP/1.1 503 Service Unavailable');
				$this->response->addHeader('Retry-After: 120');
				$this->response->addHeader('Content-Type: text/plain; charset=utf-8');
				$this->response->setOutput('The feed is being written. Try again in two minutes.');

				return null;
			}

			set_time_limit(600);

			$xml = $this->build($feed, $currency);

			// First under another name, so nobody reads half a file
			$part = $file . '.' . bin2hex(random_bytes(4));

			if ($own || file_put_contents($part, $xml) !== strlen($xml) || !rename($part, $file)) {
				$this->output($xml);

				return null;
			}

			flock($lock, LOCK_UN);
		}

		$this->output((string)file_get_contents($file));

		return null;
	}

	/**
	 * @param string $xml
	 *
	 * @return void
	 */
	private function output(string $xml): void {
		$this->response->addHeader('Content-Type: application/xml; charset=utf-8');
		$this->response->addHeader('X-Robots-Tag: noindex');
		$this->response->setOutput($xml);
	}

	/**
	 * @param string $feed
	 * @param string $currency
	 *
	 * @return string
	 */
	private function build(string $feed, string $currency): string {
		$this->load->model('extension/product_feed/feed/product_feed');
		$this->load->model('catalog/product');

		if ($this->registry->has('seo_url')) {
			$this->registry->get('seo_url')->preload(['route', 'language', 'product_id']);
		}

		$model = $this->model_extension_product_feed_feed_product_feed;

		$product_ids = $model->getProductIds((array)$this->config->get('feed_product_feed_' . $feed . '_products'), (array)$this->config->get('feed_product_feed_' . $feed . '_categories'), (bool)$this->config->get('feed_product_feed_out_of_stock'));

		$masters = array_flip($model->getMasters());
		$brands = $model->getBrands();

		$xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">' . "\n<channel>\n";
		$xml .= '<title>' . $this->escape($this->text((string)$this->config->get('config_name'))) . "</title>\n";
		$xml .= '<link>' . $this->escape((string)$this->config->get('config_url')) . "</link>\n";
		$xml .= '<description>' . $this->escape($this->text((string)$this->config->get('config_name'))) . "</description>\n";

		foreach (array_chunk($product_ids, 500) as $chunk) {
			$codes = $model->getCodes($chunk);
			$images = $model->getImages($chunk);

			// f-commerce 2.14 reads many products at once
			$products = isset($this->model_catalog_product->getProductsByIds) ? $this->model_catalog_product->getProductsByIds($chunk) : null;

			if (isset($this->model_catalog_product->preloadMainCategories)) {
				$this->model_catalog_product->preloadMainCategories($chunk);
			}

			foreach ($chunk as $product_id) {
				$product_info = $products === null ? $this->model_catalog_product->getProduct($product_id) : ($products[$product_id] ?? []);

				if (!$product_info) {
					continue;
				}

				$fields = $this->fields($feed, $currency, $product_info, $codes[$product_id] ?? [], $images[$product_id] ?? [], $brands[(int)$product_info['manufacturer_id']] ?? '', isset($masters[$product_id]));

				if (!$fields) {
					continue;
				}

				$xml .= "<item>\n";

				foreach ($fields as $name => $values) {
					foreach ((array)$values as $value) {
						if ((string)$value !== '') {
							$xml .= '<g:' . $name . '>' . $this->escape((string)$value) . '</g:' . $name . ">\n";
						}
					}
				}

				$xml .= "</item>\n";
			}
		}

		return $xml . "</channel>\n</rss>\n";
	}

	/**
	 * @param string                $feed
	 * @param string                $currency
	 * @param array<string, mixed>  $product_info
	 * @param array<string, string> $codes
	 * @param array<int, string>    $images
	 * @param string                $brand
	 * @param bool                  $master
	 *
	 * @return array<string, mixed> empty for a product that these services refuse
	 */
	private function fields(string $feed, string $currency, array $product_info, array $codes, array $images, string $brand, bool $master): array {
		$product_id = (int)$product_info['product_id'];

		$price = $this->price((float)$product_info['price'], $product_info, $currency);
		$special = $product_info['special'] ? $this->price((float)$product_info['special'], $product_info, $currency) : 0.0;

		$image = $this->image((string)$product_info['image']);

		if ($price <= 0 || !$image) {
			return [];
		}

		$name = $this->text((string)$product_info['name']);

		$description = $this->text((string)$product_info['description']) ?: $this->text((string)$product_info['meta_description']) ?: $name;

		$model = $this->text((string)$product_info['model']);

		$gtin = '';

		foreach (['gtin', 'ean', 'upc', 'jan', 'isbn'] as $code) {
			if (!$gtin && $this->isGtin($codes[$code] ?? '')) {
				$gtin = (string)preg_replace('/\D/', '', $codes[$code]);
			}
		}

		$brand = $this->text($brand);
		$mpn = $codes['mpn'] ?? '';

		$days = (int)$this->config->get('feed_product_feed_backorder');
		$backorder = (int)$product_info['quantity'] <= 0 && $days > 0 && (method_exists($this->cart, 'isStockCheckout') ? $this->cart->isStockCheckout((int)$product_info['stock_status_id']) : (bool)$this->config->get('config_stock_checkout'));
		$stock = (int)$product_info['quantity'] > 0;

		$category = $this->text((string)$this->config->get('feed_product_feed_google_category'));

		// How much is in the package, since f-commerce 3.1. Google works out the price per kilo or litre.
		$contents = (float)($product_info['contents'] ?? 0);
		$unit = $feed == 'google' && $contents > 0 ? self::UNITS[$product_info['contents_unit'] ?? ''] ?? [] : [];

		$money = fn (float $value): string => number_format($value, max(2, (int)$this->currency->getDecimalPlace($currency)), '.', '') . ' ' . $currency;

		$fields = [
			'id'                      => $this->config->get('feed_product_feed_item_id') == 'model' && $model !== '' ? $model : $product_id,
			'title'                   => $this->cut($name, 150),
			'description'             => $this->cut($description, 5000),
			'link'                    => html_entity_decode($this->url->link('product/product', 'language=' . $this->config->get('config_language') . '&product_id=' . $product_id, true), ENT_QUOTES, 'UTF-8'),
			'image_link'              => $image,
			'additional_image_link'   => array_slice(array_values(array_diff(array_unique(array_filter(array_map($this->image(...), $images))), [$image])), 0, 10),
			'availability'            => $feed == 'google' ? ($stock ? 'in_stock' : ($backorder ? 'backorder' : 'out_of_stock')) : ($stock || $backorder ? 'in stock' : 'out of stock'),
			'availability_date'       => $feed == 'google' && $backorder ? date('Y-m-d', time() + $days * 86400) : '',
			'price'                   => $money($price),
			'sale_price'              => '',
			'sale_price_effective_date' => '',
			'unit_pricing_measure'    => $unit ? $contents . ' ' . $unit[0] : '',
			'unit_pricing_base_measure' => $unit ? '1 ' . $unit[1] : '',
			'condition'               => 'new',
			'brand'                   => $this->cut($brand, 70),
			'gtin'                    => $gtin,
			'mpn'                     => $this->cut($mpn, 70),
			'identifier_exists'       => $gtin || ($brand !== '' && $mpn !== '') ? '' : 'no',
			'product_type'            => $this->cut(implode(' > ', array_map(fn (array $category): string => $this->text((string)$category['name']), $this->model_catalog_product->getMainCategories($product_id))), 750),
			'google_product_category' => $category,
			'item_group_id'           => (int)$product_info['master_id'] ?: ($master ? $product_id : '')
		];

		if ($special > 0 && $special < $price) {
			$fields['sale_price'] = $money($special);

			$end = $this->model_catalog_product->getSpecialDateEnd($product_id);

			if ($end) {
				$fields['sale_price_effective_date'] = date('Y-m-d\TH:iO', strtotime('today')) . '/' . date('Y-m-d\TH:iO', strtotime($end));
			}
		}

		return $fields;
	}

	/**
	 * The price as guests see it on the product page
	 *
	 * @param float                $price
	 * @param array<string, mixed> $product_info
	 * @param string               $currency
	 *
	 * @return float
	 */
	private function price(float $price, array $product_info, string $currency): float {
		return round((float)$this->currency->convert((float)$this->tax->calculate($price, (int)$product_info['tax_class_id'], (bool)$this->config->get('config_tax')), (string)$this->config->get('config_currency'), $currency), max(2, (int)$this->currency->getDecimalPlace($currency)));
	}

	/**
	 * A barcode with the right number of digits and a right last digit. Google refuses products with a wrong one.
	 *
	 * @param string $value
	 *
	 * @return bool
	 */
	private function isGtin(string $value): bool {
		$value = (string)preg_replace('/[\s-]/', '', $value);

		if (!preg_match('/^(\d{8}|\d{12,14})$/', $value) || (int)$value == 0) {
			return false;
		}

		$sum = 0;

		foreach (array_reverse(str_split(substr($value, 0, -1))) as $key => $digit) {
			$sum += (int)$digit * ($key % 2 ? 1 : 3);
		}

		return (10 - $sum % 10) % 10 == (int)substr($value, -1);
	}

	/**
	 * @param string $image path in the image folder
	 *
	 * @return string its address, in the original size
	 */
	private function image(string $image): string {
		$image = html_entity_decode($image, ENT_QUOTES, 'UTF-8');

		if ($image === '' || !is_file(DIR_IMAGE . $image)) {
			return '';
		}

		return $this->config->get('config_url') . 'image/' . implode('/', array_map('rawurlencode', explode('/', $image)));
	}

	/**
	 * Text without HTML
	 *
	 * @param string $html
	 *
	 * @return string
	 */
	private function text(string $html): string {
		$html = html_entity_decode($html, ENT_QUOTES, 'UTF-8');
		$html = (string)preg_replace(['~<(script|style)\b.*?</\1>~is', '~<(br|/p|/div|/li|/h\d|/tr)\b[^>]*>~i'], ' ', $html);

		return trim((string)preg_replace('/[\s\x{00A0}]+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8')));
	}

	/**
	 * @param string $text
	 * @param int    $length
	 *
	 * @return string
	 */
	private function cut(string $text, int $length): string {
		return mb_strlen($text, 'UTF-8') > $length ? rtrim(mb_substr($text, 0, $length - 1, 'UTF-8')) . '…' : $text;
	}

	/**
	 * @param string $text
	 *
	 * @return string
	 */
	private function escape(string $text): string {
		// Characters that XML does not allow
		$text = (string)preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub($text, 'UTF-8'));

		return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
	}
}
