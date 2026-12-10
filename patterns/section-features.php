<?php
/**
 * Title: بخش — مزیت‌ها
 * Slug: offlineops/section-features
 * Categories: offlineops-sections
 * Description: Three reassurance columns — wording and icons come from Store Settings.
 *
 * The columns used to be static markup here. They are a dynamic block now, so
 * the client edits them in Store Settings rather than in the page, and every
 * placement of this pattern stays in step. No background: the row sits on the
 * page rather than reading as a separate band.
 */

// No features, no section. The block would return an empty string on its own,
// but this wrapper carries the vertical padding, so without the guard an
// emptied row still leaves a band of blank space behind. Same reasoning as
// section-latest-by-cat.php bailing when its category is empty.
if ( ! function_exists( 'offlineops_features' ) || ! offlineops_features() ) {
	return;
}
?>
<!-- wp:group {"align":"full","templateLock":"contentOnly","style":{"spacing":{"padding":{"top":"var:preset|spacing|60","bottom":"var:preset|spacing|60"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull" style="padding-top:var(--wp--preset--spacing--60);padding-bottom:var(--wp--preset--spacing--60)">
<!-- wp:offlineops/features {"align":"wide"} /-->
</div>
<!-- /wp:group -->
