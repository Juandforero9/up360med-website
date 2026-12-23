<?php
/**
 * One place for field hints: every hint sits under its field, always visible (what WordPress itself does).
 *
 * Fields used a mix of a "?" icon (help), a subtitle and a description. They are merged into the single description
 * that the framework prints under the field. Only how the settings are shown changes, never a field id or a value.
 *
 * @package H5VP
 */

namespace H5VP\Services;

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class FieldHelp
{
	/**
	 * Settings screens this applies to (Codestar unique ids).
	 */
	const SCREENS = ['_h5vp_', 'h5vp_quick', 'h5vp_option'];

	/**
	 * Field types that only show something and have no value to explain.
	 */
	const PLAIN_TYPES = ['content', 'notice', 'heading', 'subheading', 'submessage', 'callback'];

	/**
	 * Field types that hold other fields: their inner fields get the tooltip, the container keeps its own text.
	 */
	const CONTAINER_TYPES = ['group', 'repeater', 'fieldset', 'accordion', 'tabbed'];

	public function register()
	{
		foreach (self::SCREENS as $screen) {
			add_filter('csf_' . $screen . '_sections', [$this, 'sections'], 30);
		}
	}

	/**
	 * @param array $sections Codestar sections.
	 * @return array
	 */
	public function sections($sections)
	{
		if (!is_array($sections)) {
			return $sections;
		}
		foreach ($sections as $i => $section) {
			if (is_array($section) && !empty($section['fields']) && is_array($section['fields'])) {
				$sections[$i]['fields'] = array_map([$this, 'field'], $section['fields']);
			}
		}
		return $sections;
	}

	/**
	 * @param mixed $field A Codestar field.
	 * @return mixed
	 */
	public function field($field)
	{
		if (!is_array($field)) {
			return $field;
		}
		$type = isset($field['type']) ? $field['type'] : '';

		// The fields inside a group, repeater, accordion or tab set are explained the same way.
		if (in_array($type, self::CONTAINER_TYPES, true)) {
			if (!empty($field['fields']) && is_array($field['fields'])) {
				$field['fields'] = array_map([$this, 'field'], $field['fields']);
			}
			foreach (['accordions', 'tabs'] as $key) {
				if (!empty($field[$key]) && is_array($field[$key])) {
					foreach ($field[$key] as $j => $inner) {
						if (is_array($inner) && !empty($inner['fields']) && is_array($inner['fields'])) {
							$field[$key][$j]['fields'] = array_map([$this, 'field'], $inner['fields']);
						}
					}
				}
			}
		}

		if (empty($field['id']) || in_array($type, self::PLAIN_TYPES, true) || !$this->has_title($field)) {
			return $field;
		}

		$parts = [];
		foreach (['help', 'subtitle', 'desc'] as $key) {
			if (isset($field[$key]) && is_string($field[$key]) && '' !== trim($field[$key])) {
				$parts[] = trim($field[$key]);
			}
			unset($field[$key]);
		}
		if ($parts) {
			$field['desc'] = implode(' ', $parts);
		}
		return $field;
	}

	/**
	 * @param array $field A Codestar field.
	 * @return bool True when the field has a visible title to put the icon next to.
	 */
	private function has_title($field)
	{
		return isset($field['title']) && is_string($field['title']) && '' !== trim(wp_strip_all_tags($field['title']));
	}


}
