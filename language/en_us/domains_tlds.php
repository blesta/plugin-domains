<?php

// Errors
$lang['DomainsTlds.!error.tld.empty'] = 'Please enter a TLD.';
$lang['DomainsTlds.!error.tld.exists'] = 'The TLD already exists in the company.';
$lang['DomainsTlds.!error.tld.not_exists'] = 'The TLD does not exist in the company.';
$lang['DomainsTlds.!error.tld.length'] = 'The TLD must be at least 3 characters long.';
$lang['DomainsTlds.!error.tld_id.exists'] = 'Invalid TLD ID.';
$lang['DomainsTlds.!error.package_id.exists'] = 'Invalid package ID.';
$lang['DomainsTlds.!error.package_group_id.exists'] = 'Invalid package group ID.';
$lang['DomainsTlds.!error.module_id.exists'] = 'Invalid module ID.';
$lang['DomainsTlds.!error.module_id.no_rows'] = 'The selected module has no configured module rows. Please configure the module before migrating.';
$lang['DomainsTlds.!error.commpany_id.exists'] = 'Invalid company ID.';
$lang['DomainsTlds.!error.dns_management.valid'] = 'Invalid value for DNS Management, must be 0 or 1.';
$lang['DomainsTlds.!error.email_forwarding.valid'] = 'Invalid value for Email Forwarding, must be 0 or 1.';
$lang['DomainsTlds.!error.id_protection.valid'] = 'Invalid value for ID Protection, must be 0 or 1.';
$lang['DomainsTlds.!error.epp_code.valid'] = 'Invalid value for EPP Code, must be 0 or 1.';
$lang['DomainsTlds.!error.ns.invalid'] = '"%1$s" is not a valid nameserver.'; // %1$s is the nameserver
$lang['DomainsTlds.!error.grace_period_days.valid'] = 'The grace period days must be a whole number from 0 to 9999.';
$lang['DomainsTlds.!error.redemption_period_days.valid'] = 'The redemption period days must be a whole number from 0 to 9999.';
$lang['DomainsTlds.!error.fees.currency'] = 'Invalid currency for the grace and redemption period prices.';
$lang['DomainsTlds.!error.fees.grace_period_price'] = 'The %1$s grace period price must be a number of 0 or more.'; // %1$s is the currency code
$lang['DomainsTlds.!error.fees.redemption_period_price'] = 'The %1$s redemption period price must be a number of 0 or more.'; // %1$s is the currency code

$lang['DomainsTlds.!error.package_pricing.count'] = 'The pricing cannot be disabled, the TLD must have at least one pricing.';
$lang['DomainsTlds.!error.package_pricing.service'] = 'The pricing could not be disabled because a service is currently using it.';
$lang['DomainsTlds.!error.tld.supported'] = 'The provided TLD is unsupported by the selected registrar module.';
$lang['DomainsTlds.!error.feature.unsupported'] = 'The %1$s feature is unsupported by the selected registrar module.'; // %1$s is the feature name


// TLD Fields
$lang['DomainsTlds.getTldFields.group'] = 'Group';
