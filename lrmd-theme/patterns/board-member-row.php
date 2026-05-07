<?php
/**
 * Title: Board: Member Row
 * Slug: lrmd-theme/board-member-row
 * Categories: team
 * Viewport Width: 960
 * Description: Single board member row with name, callsign, role, and contact. Stack multiples to build the full board table.
 */
?>

<!-- wp:group {"style":{"spacing":{"padding":{"top":"0.75rem","bottom":"0.75rem"},"margin":{"bottom":"0"}},"border":{"bottom":{"color":"#d9d5cc","width":"1px","style":"solid"}}},"layout":{"type":"flex","flexWrap":"wrap","alignItems":"center","columnGap":"1.5rem"}} -->
<div class="wp-block-group" style="border-bottom:1px solid #d9d5cc;padding-top:0.75rem;padding-bottom:0.75rem;margin-bottom:0">

	<!-- wp:group {"style":{"layout":{"selfStretch":"fixed","flexSize":"220px"}},"layout":{"type":"constrained"}} -->
	<div class="wp-block-group" style="width:220px">
		<!-- wp:paragraph {"style":{"typography":{"fontWeight":"700","fontSize":"15px"},"spacing":{"margin":{"bottom":"0"}}}} -->
		<p style="font-weight:700;font-size:15px;margin-bottom:0">Vardas Pavardė</p>
		<!-- /wp:paragraph -->
		<!-- wp:paragraph {"textColor":"muted","style":{"typography":{"fontSize":"13px"},"spacing":{"margin":{"top":"0.1rem","bottom":"0"}}}} -->
		<p class="has-muted-color has-text-color" style="font-size:13px;margin-top:0.1rem;margin-bottom:0">LY1XX</p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:paragraph {"style":{"layout":{"selfStretch":"fill"},"typography":{"fontSize":"15px"},"spacing":{"margin":{"bottom":"0"}}}} -->
	<p style="font-size:15px;margin-bottom:0">Pirmininkas</p>
	<!-- /wp:paragraph -->

	<!-- wp:paragraph {"textColor":"muted","style":{"typography":{"fontSize":"13px"},"spacing":{"margin":{"bottom":"0"}}}} -->
	<p class="has-muted-color has-text-color" style="font-size:13px;margin-bottom:0"><a href="mailto:pirmininkas@lrmd.lt">pirmininkas@lrmd.lt</a></p>
	<!-- /wp:paragraph -->

</div>
<!-- /wp:group -->
