<?php
class postaffiliatepro_Util_JotFormHelper extends postaffiliatepro_Base {

	public function trackSubmission($url, $account) {
		// check if this is a submission
		if (!isset($_REQUEST['enteryour']) && !isset($_REQUEST['email']) && !isset($_REQUEST['lastname'])) {
			return false;
		}

		$campaignId = get_option(postaffiliatepro::JOTFORM_COMMISSION_CAMPAIGN);
		// print sale tracker code
		$result = '<script type="text/javascript">
document.write(decodeURI("%3Cscript id=\'pap_x2s6df8d\' src=\'" + (("https:" == document.location.protocol) ? "https://" : "http://") +
"'.$url.'scripts/trackjs.js\' type=\'text/javascript\'%3E%3C/script%3E"));
</script>
<script type="text/javascript">'."
PostAffTracker.setAccountId('$account');

var sale = PostAffTracker.createSale();
sale.setOrderID('".$_REQUEST['email']."');
sale.setProductID('".$_REQUEST['name']." ".$_REQUEST['lastname']."');
sale.setData1('".$_REQUEST['email']."');\n";
		if ($campaignId != '') {
			$result .= "sale.setCampaignID('$campaignId');\n";
		}

		echo $result."PostAffTracker.register();</script>";
	}

}
