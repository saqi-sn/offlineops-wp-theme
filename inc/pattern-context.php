<?php
/**
 * Make patterns inside block templates inherit their parent's block context.
 *
 * @package OfflineOps
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Flatten `wp:pattern` references in block templates before they render.
 *
 * `render_block_core_pattern()` renders a pattern with `do_blocks()`, which
 * builds fresh WP_Block instances with *no parent context*. Any block inside
 * a pattern therefore renders context-blind, even when the pattern sits
 * directly inside a block that provides context.
 *
 * That silently broke every shop filter. Woo's `product-filters` block passes
 * its `filterParams` context down to its inner blocks; the filters read it to
 * learn the current query, and each one hides itself when it is missing:
 *
 *     // ProductFilterPrice::get_filtered_price()
 *     if ( ! isset( $block->context['filterParams'] ) ) {
 *         return array();       // -> max_range 0 -> wc-block-product-filter--hidden
 *     }
 *
 * Because our filters arrive via `offlineops/shop-filters`, the context stopped at
 * the pattern boundary and all five filters rendered as display:none — price,
 * colour, size, stock and active. It looked exactly like empty lookup tables,
 * which is the wrong trail: `wc_product_attributes_lookup` and
 * `wc_product_meta_lookup` are populated and the Store API reports correct
 * counts. The data was never the problem; the context was.
 *
 * It was invisible in the Site Editor because the editor already resolves
 * patterns server-side — `WP_REST_Templates_Controller::prepare_item_for_response()`
 * runs exactly the parse/resolve/serialize below. Core simply never does it on
 * the front end, so the editor and the front end disagreed.
 *
 * Doing it here makes them agree. Patterns stay patterns in the theme (
 * `offlineops/shop-filters` still resolves `attributeId` at runtime, which static
 * template markup cannot), but by render time they are real inner blocks and
 * context flows normally.
 *
 * One behavioural note: inlining skips the `$wp_embed->autoembed()` pass that
 * `render_block_core_pattern()` applies, so a pattern holding a bare URL on
 * its own line would no longer auto-embed. None of ours do; use a real embed
 * block if that is ever needed.
 *
 * @param WP_Block_Template|null $template The template being loaded.
 * @return WP_Block_Template|null The template, patterns inlined.
 */
function offlineops_resolve_template_patterns( $template ) {
	if ( ! $template instanceof WP_Block_Template || ! is_string( $template->content ) ) {
		return $template;
	}

	// Nothing to do for the overwhelming majority of templates.
	if ( ! str_contains( $template->content, 'wp:pattern' ) ) {
		return $template;
	}

	// Renamed from the private `_resolve_pattern_blocks()` in WP 6.7.
	$resolver = function_exists( 'resolve_pattern_blocks' )
		? 'resolve_pattern_blocks'
		: ( function_exists( '_resolve_pattern_blocks' ) ? '_resolve_pattern_blocks' : null );

	if ( null === $resolver ) {
		return $template;
	}

	$template->content = serialize_blocks( $resolver( parse_blocks( $template->content ) ) );

	return $template;
}
add_filter( 'get_block_file_template', 'offlineops_resolve_template_patterns' );
add_filter( 'get_block_template', 'offlineops_resolve_template_patterns' );

/**
 * The same, for the list form of the lookup.
 *
 * The front end does not go through `get_block_template()`. `resolve_block_template()`
 * calls `get_block_templates()` — the plural — and takes the first match, so the
 * singular filters above never fire for a page request. They are kept because the
 * editor and REST layer do use them; this one is what actually fixes the front end.
 *
 * @param WP_Block_Template[] $templates The templates found.
 * @return WP_Block_Template[] The templates, patterns inlined.
 */
function offlineops_resolve_templates_patterns( $templates ) {
	if ( ! is_array( $templates ) ) {
		return $templates;
	}

	return array_map( 'offlineops_resolve_template_patterns', $templates );
}
add_filter( 'get_block_templates', 'offlineops_resolve_templates_patterns' );
