<?php
namespace Fcommerce\Admin\Controller\Extension\ProductFeed\Feed;

use Fcommerce\System\Library\SettingForm;

/**
 * Class ProductFeed
 *
 * Settings, for each store
 */
class ProductFeed extends \Fcommerce\System\Engine\Controller {
	private const ROUTE = 'extension/product_feed/feed/product_feed';
	private const CODE = 'feed_product_feed';

	/**
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	private function tabs(): array {
		$this->load->model('setting/setting');
		$this->load->model('catalog/product');
		$this->load->model('catalog/category');

		$saved = $this->model_setting_setting->getSetting(self::CODE, (int)($this->request->get['store_id'] ?? 0));

		$categories = [];

		foreach ($this->model_catalog_category->getCategories(['sort' => 'name']) as $category) {
			$categories[(int)$category['category_id']] = $category['name'];
		}

		$tabs = ['general' => [
			'feed_product_feed_status'          => ['type' => 'switch'],
			'feed_product_feed_item_id'         => ['type' => 'select', 'options' => ['product_id' => $this->language->get('text_product_id'), 'model' => $this->language->get('text_model')]],
			'feed_product_feed_out_of_stock'    => ['type' => 'switch', 'default' => 1],
			'feed_product_feed_backorder'       => ['type' => 'number'],
			'feed_product_feed_google_category' => ['type' => 'text']
		]];

		foreach (['google', 'meta'] as $feed) {
			$products = [];

			foreach ((array)($saved['feed_product_feed_' . $feed . '_products'] ?? []) as $product_id) {
				$product_info = $this->model_catalog_product->getProduct((int)$product_id);

				if ($product_info) {
					$products[(int)$product_id] = $product_info['name'];
				}
			}

			$tabs[$feed] = [
				'feed_product_feed_' . $feed . '_products'   => ['type' => 'products', 'options' => $products, 'label' => $this->language->get('entry_products'), 'help' => $this->language->get('help_products'), 'placeholder' => $this->language->get('text_search')],
				'feed_product_feed_' . $feed . '_categories' => ['type' => 'checkboxes', 'options' => $categories, 'label' => $this->language->get('entry_categories'), 'help' => $this->language->get('help_categories')]
			];
		}

		return $tabs;
	}

	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language(self::ROUTE);

		$this->document->setTitle($this->language->get('heading_title'));

		$store_id = (int)($this->request->get['store_id'] ?? 0);
		$token = 'user_token=' . $this->session->data['user_token'];

		$data['breadcrumbs'] = [
			['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', $token)],
			['text' => $this->language->get('text_extension'), 'href' => $this->url->link('plugin/extension', $token . '&type=feed')],
			['text' => $this->language->get('heading_title'), 'href' => $this->url->link(self::ROUTE, $token . '&store_id=' . $store_id)]
		];

		$this->load->model('setting/store');
		$this->load->model('setting/setting');

		$data['stores'] = array_merge([['store_id' => 0, 'name' => $this->config->get('config_name')]], $this->model_setting_store->getStores());
		$data['store_id'] = $store_id;
		$data['store_url'] = $this->url->link(self::ROUTE, $token . '&store_id=', true);

		$data['setting_tabs'] = SettingForm::build($this->language, $this->tabs(), $this->model_setting_setting->getSetting(self::CODE, $store_id), self::CODE . '_');

		$data['save'] = $this->url->link(self::ROUTE . '.save', $token . '&store_id=' . $store_id);
		$data['back'] = $this->url->link('plugin/extension', $token . '&type=feed');

		$store_info = $store_id ? $this->model_setting_store->getStore($store_id) : [];
		$base = $store_info['url'] ?? HTTP_CATALOG;

		$this->load->model('localisation/language');

		$data['feeds'] = [];

		foreach ($this->model_localisation_language->getLanguages() as $language) {
			if ($language['status']) {
				foreach (['google' => 'Google', 'meta' => 'Meta'] as $feed => $name) {
					$data['feeds'][] = ['name' => $name . ' · ' . $language['name'], 'href' => $base . 'index.php?route=' . self::ROUTE . '&feed=' . $feed . '&language=' . $language['code']];
				}
			}
		}

		$setting = $this->model_setting_setting->getSetting(self::CODE, $store_id);

		$data['on'] = !empty($setting['feed_product_feed_status']);
		$data['hidden'] = (bool)($this->model_setting_setting->getValue('config_customer_price', $store_id) ?: (!$store_id && $this->config->get('config_customer_price')));

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view(self::ROUTE, $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language(self::ROUTE);
		$this->load->model('setting/setting');

		$store_id = (int)($this->request->get['store_id'] ?? 0);

		$json = [];

		if (!$this->user->hasPermission('modify', self::ROUTE)) {
			$json['error']['warning'] = $this->language->get('error_permission');
		}

		$values = SettingForm::values($this->tabs(), $this->request->post, $this->model_setting_setting->getSetting(self::CODE, $store_id));

		if (!isset($json['error']['warning']) && $values['feed_product_feed_backorder'] !== '' && ((int)$values['feed_product_feed_backorder'] < 1 || (int)$values['feed_product_feed_backorder'] > 360)) {
			$json['error']['feed_product_feed_backorder'] = $this->language->get('error_backorder');
		}

		if (!$json) {
			// The next visit makes new files
			array_map('unlink', glob(DIR_CACHE . 'product_feed.*.xml') ?: []);
		}

		if (!$json) {
			$this->model_setting_setting->editSetting(self::CODE, $values, $store_id);

			$json['success'] = $this->language->get('text_success');
		} elseif (!isset($json['error']['warning'])) {
			$json['error']['warning'] = $this->language->get('error_warning');
		}

		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json));
	}
}
