<?php
/**
 * Title: Diploma: Program Card
 * Slug: lrmd-theme/diploma-card
 * Categories: text
 * Viewport Width: 960
 * Description: Two-column card: diploma image on the left, name/requirements/CTA on the right.
 */
?>

<!-- wp:columns {"style":{"spacing":{"margin":{"bottom":"2rem"},"blockGap":"2rem"},"border":{"bottom":{"color":"#d9d5cc","width":"1px","style":"solid"},"radius":"4px"}},"backgroundColor":"white"} -->
<div class="wp-block-columns has-white-background-color has-background" style="border-bottom:1px solid #d9d5cc;border-radius:4px;margin-bottom:2rem">

	<!-- wp:column {"width":"30%","style":{"spacing":{"padding":{"top":"1rem","bottom":"1rem","left":"1rem","right":"0"}}}} -->
	<div class="wp-block-column" style="flex-basis:30%;padding-top:1rem;padding-bottom:1rem;padding-left:1rem">
		<!-- wp:image {"sizeSlug":"medium","linkDestination":"none","style":{"border":{"radius":"4px"}}} -->
		<figure class="wp-block-image size-medium" style="border-radius:4px"><img src="" alt="Diplomo nuotrauka"/></figure>
		<!-- /wp:image -->
	</div>
	<!-- /wp:column -->

	<!-- wp:column {"width":"70%","style":{"spacing":{"padding":{"top":"1rem","bottom":"1rem","right":"1rem","left":"0"}}}} -->
	<div class="wp-block-column" style="flex-basis:70%;padding-top:1rem;padding-bottom:1rem;padding-right:1rem">

		<!-- wp:heading {"level":3,"style":{"spacing":{"margin":{"bottom":"0.5rem"}}}} -->
		<h3 class="wp-block-heading">Vytis diplomas</h3>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"style":{"spacing":{"margin":{"bottom":"1rem"}}}} -->
		<p style="margin-bottom:1rem">Reikalavimai: susisiekti su LY stotimis visuose Lietuvos rajonuose. Pateikite QSL korteles arba elektroninį žurnalą.</p>
		<!-- /wp:paragraph -->

		<!-- wp:buttons -->
		<div class="wp-block-buttons">
			<!-- wp:button {"backgroundColor":"gold","textColor":"navy","style":{"border":{"radius":"4px"},"typography":{"fontSize":"14px","fontWeight":"700"}}} -->
			<div class="wp-block-button"><a class="wp-block-button__link has-gold-background-color has-navy-color has-text-color has-background" style="border-radius:4px;font-size:14px;font-weight:700">Gauti diplomą</a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->

	</div>
	<!-- /wp:column -->

</div>
<!-- /wp:columns -->
