<?php
namespace Fcommerce\Catalog\Model\Extension\ProductFeed\Feed;
/**
 * Class ProductFeed
 */
class ProductFeed extends \Fcommerce\System\Engine\Model {
	/**
	 * Products of this store that are on sale now, without the ones that are left out
	 *
	 * @param array<int, int> $products
	 * @param array<int, int> $categories with everything inside them
	 * @param bool            $empty      also products without stock
	 *
	 * @return array<int, int>
	 */
	public function getProductIds(array $products, array $categories, bool $empty): array {
		$sql = "SELECT `p`.`product_id` FROM `" . DB_PREFIX . "product` `p` INNER JOIN `" . DB_PREFIX . "product_to_store` `p2s` ON (`p2s`.`product_id` = `p`.`product_id` AND `p2s`.`store_id` = '" . (int)$this->config->get('config_store_id') . "') WHERE `p`.`status` = '1' AND `p`.`date_available` <= NOW() AND `p`.`image` != ''";

		if (!$empty) {
			$sql .= " AND `p`.`quantity` > '0'";
		}

		if ($products) {
			$sql .= " AND `p`.`product_id` NOT IN (" . implode(',', array_map('intval', $products)) . ")";
		}

		if ($categories) {
			$sql .= " AND NOT EXISTS (SELECT 1 FROM `" . DB_PREFIX . "product_to_category` `p2c` INNER JOIN `" . DB_PREFIX . "category_path` `cp` ON (`cp`.`category_id` = `p2c`.`category_id`) WHERE `p2c`.`product_id` = `p`.`product_id` AND `cp`.`path_id` IN (" . implode(',', array_map('intval', $categories)) . "))";
		}

		return array_map('intval', array_column($this->db->query($sql . " ORDER BY `p`.`product_id`")->rows, 'product_id'));
	}

	/**
	 * Codes such as EAN and MPN
	 *
	 * @param array<int, int> $product_ids
	 *
	 * @return array<int, array<string, string>>
	 */
	public function getCodes(array $product_ids): array {
		$data = [];

		foreach ($this->db->query("SELECT `product_id`, `code`, `value` FROM `" . DB_PREFIX . "product_code` WHERE `product_id` IN (" . implode(',', $product_ids) . ")")->rows as $row) {
			$data[(int)$row['product_id']][strtolower($row['code'])] = trim(html_entity_decode($row['value'], ENT_QUOTES, 'UTF-8'));
		}

		return $data;
	}

	/**
	 * More pictures
	 *
	 * @param array<int, int> $product_ids
	 *
	 * @return array<int, array<int, string>>
	 */
	public function getImages(array $product_ids): array {
		$data = [];

		foreach ($this->db->query("SELECT `product_id`, `image` FROM `" . DB_PREFIX . "product_image` WHERE `product_id` IN (" . implode(',', $product_ids) . ") AND `image` != '' ORDER BY `sort_order`, `product_image_id`")->rows as $row) {
			$data[(int)$row['product_id']][] = $row['image'];
		}

		return $data;
	}

	/**
	 * @return array<int, string>
	 */
	public function getBrands(): array {
		return array_column($this->db->query("SELECT `manufacturer_id`, `name` FROM `" . DB_PREFIX . "manufacturer`")->rows, 'name', 'manufacturer_id');
	}

	/**
	 * Products that have variants
	 *
	 * @return array<int, int>
	 */
	public function getMasters(): array {
		return array_map('intval', array_column($this->db->query("SELECT DISTINCT `master_id` FROM `" . DB_PREFIX . "product` WHERE `master_id` > '0' AND `status` = '1'")->rows, 'master_id'));
	}
}
