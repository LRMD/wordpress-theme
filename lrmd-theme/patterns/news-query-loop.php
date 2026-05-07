<?php
/**
 * Title: News: Recent Posts List
 * Slug: lrmd-theme/news-query-loop
 * Categories: posts
 * Viewport Width: 960
 * Description: Date + title + excerpt list of the 5 most recent posts. Drop into any page to embed a news feed.
 */
?>

<!-- wp:group {"style":{"spacing":{"padding":{"top":"0","bottom":"0"}}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group">

	<!-- wp:query {"queryId":10,"query":{"perPage":5,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":false},"layout":{"type":"default"}} -->
	<div class="wp-block-query">

		<!-- wp:post-template {"layout":{"type":"default"}} -->
			<!-- wp:group {"style":{"spacing":{"padding":{"top":"1.25rem","bottom":"1.25rem"},"margin":{"bottom":"0"}},"border":{"bottom":{"color":"#d9d5cc","width":"1px","style":"solid"}}},"layout":{"type":"constrained"}} -->
			<div class="wp-block-group" style="border-bottom:1px solid #d9d5cc;padding-top:1.25rem;padding-bottom:1.25rem;margin-bottom:0">
				<!-- wp:post-date {"textColor":"muted","style":{"typography":{"fontSize":"13px"}}} /-->
				<!-- wp:post-title {"isLink":true,"level":3,"style":{"typography":{"fontWeight":"400"},"spacing":{"margin":{"top":"0.25rem","bottom":"0.5rem"}}}} /-->
				<!-- wp:post-excerpt {"moreText":"Skaityti daugiau →","excerptLength":25} /-->
			</div>
			<!-- /wp:group -->
		<!-- /wp:post-template -->

		<!-- wp:query-no-results -->
			<!-- wp:paragraph -->
			<p>Įrašų nerasta.</p>
			<!-- /wp:paragraph -->
		<!-- /wp:query-no-results -->

	</div>
	<!-- /wp:query -->

</div>
<!-- /wp:group -->
