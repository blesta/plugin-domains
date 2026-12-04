<?php

/**
 * Domain Manager TLDs Management Model
 *
 * @package blesta
 * @subpackage plugins.domains
 * @copyright Copyright (c) 2010, Phillips Data, Inc.
 * @license http://www.blesta.com/license/ The Blesta License Agreement
 * @link https://www.blesta.com Blesta
 */
class DomainsDomains extends DomainsModel
{
    /**
     * Returns a list with all the Domains for the given company
     *
     * @param array $filters A list of filters for the query
     *
     *  - client_id The client ID (optional)
     *  - company_id The ID of the company for which this domain is available (optional)
     *  - excluded_pricing_term The pricing term by which to exclude results (optional)
     *  - module_id The module ID on which to filter packages (optional)
     *  - pricing_period The pricing period for which to fetch services (optional)
     *  - package_id The package ID (optional)
     *  - package_name The (partial) name of the packages for which to fetch services (optional)
     *  - service_meta The (partial) value of meta data on which to filter services (optional)
     *  - status The status type of the services to fetch (optional, default 'active'):
     *    - active All active services
     *    - canceled All canceled services
     *    - pending All pending services
     *    - suspended All suspended services
     *    - in_review All services that require manual review before they may become pending
     *    - scheduled_cancellation All services scheduled to be canceled
     *    - all All active/canceled/pending/suspended/in_review
     * @param array $order A key/value pair array of fields to order the results by
     * @return array An array of stdClass objects
     */
    public function getAll(array $filters = [], array $order = ['id' => 'asc'], array $formatted_filters = [])
    {
        Loader::loadModels($this, ['Services', 'Companies', 'ModuleManager']);

        $filters['company_id'] = $filters['company_id'] ?? Configure::get('Blesta.company_id');

        // Filter by package group
        $package_group_id = $this->Companies->getSetting($filters['company_id'], 'domains_package_group');
        $filters['package_group_id'] = $package_group_id ? $package_group_id->value : null;

        $services = $this->Services->getAll($order, true, $filters, $formatted_filters);

        // Add domain fields
        foreach ($services as $index => &$service) {
            $domain = $this->Record->select()
                ->from('domains_domains')
                ->where('service_id', '=', $service->id)
                ->fetch();
            if (isset($filters['awaiting_sync']) && !$domain->awaiting_sync) {
                unset($services[$index]);
                continue;
            }

            $module = $this->ModuleManager->initModule($service->package->module_id);
            $service->registrar = $module->getName();
            $service->renewal_price = $this->Services->getRenewalPrice($service->id);
            $service->registration_date = $this->getRegistrationDate($service->id);
            $service->expiration_date = $this->getExpirationDate($service->id);
            $service->found = $domain->found;
        }

        return $services;
    }

    /**
     * Returns a list of Domains for the given company
     *
     * @param array $filters A list of filters for the query
     *
     *  - client_id The client ID (optional)
     *  - company_id The ID of the company for which this domain is available (optional)
     *  - excluded_pricing_term The pricing term by which to exclude results (optional)
     *  - module_id The module ID on which to filter packages (optional)
     *  - pricing_period The pricing period for which to fetch services (optional)
     *  - package_id The package ID (optional)
     *  - package_name The (partial) name of the packages for which to fetch services (optional)
     *  - service_meta The (partial) value of meta data on which to filter services (optional)
     *  - status The status type of the services to fetch (optional, default 'active'):
     *    - active All active services
     *    - canceled All canceled services
     *    - pending All pending services
     *    - suspended All suspended services
     *    - in_review All services that require manual review before they may become pending
     *    - scheduled_cancellation All services scheduled to be canceled
     *    - all All active/canceled/pending/suspended/in_review
     * @param int $page The page number of results to fetch
     * @param array $order A key/value pair array of fields to order the results by
     * @return array An array of stdClass objects
     */
    public function getList(array $filters = [], $page = 1, array $order = ['order' => 'asc'])
    {
        Loader::loadModels($this, ['Services', 'Companies', 'ModuleManager']);

        // Filter by type
        $filters['type'] = 'domains';

        // Filter by price override
        $formatted_filters = [];
        $this->applyPriceOverrideFilter($filters, $formatted_filters);

        // Set service status
        $status = $filters['status'] ?? 'active';
        $client_id = $filters['client_id'] ?? null;
        $this->applyRedemptionFilter($status, $filters, $formatted_filters);

        $services = $this->Services->getList($client_id, $status, $page, $order, true, $filters, $formatted_filters);

        // Add domain fields
        foreach ($services as &$service) {
            $module = $this->ModuleManager->initModule($service->package->module_id);
            $service->registrar = $module->getName();
            $service->renewal_price = $this->Services->getRenewalPrice($service->id);
            $service->registration_date = $this->getRegistrationDate($service->id);
            $service->expiration_date = $this->getExpirationDate($service->id);

            $found = $this->Record->select()
                ->from('domains_domains')
                ->where('service_id', '=', $service->id)
                ->fetch();
            $service->found = $found->found ?? '1';
        }

        return $services;
    }

    /**
     * Returns the total number of Domains for the given filters
     *
     * @param array $filters A list of filters for the query
     *
     *  - client_id The client ID (optional)
     *  - company_id The ID of the company for which this domain is available (optional)
     *  - excluded_pricing_term The pricing term by which to exclude results (optional)
     *  - module_id The module ID on which to filter packages (optional)
     *  - pricing_period The pricing period for which to fetch services (optional)
     *  - package_id The package ID (optional)
     *  - package_name The (partial) name of the packages for which to fetch services (optional)
     *  - service_meta The (partial) value of meta data on which to filter services (optional)
     *  - status The status type of the services to fetch (optional, default 'active'):
     *    - active All active services
     *    - canceled All canceled services
     *    - pending All pending services
     *    - suspended All suspended services
     *    - in_review All services that require manual review before they may become pending
     *    - scheduled_cancellation All services scheduled to be canceled
     *    - all All active/canceled/pending/suspended/in_review
     * @return int The total number of TLDs for the given filters
     */
    public function getListCount(array $filters = [])
    {
        Loader::loadModels($this, ['Services', 'Companies', 'ModuleManager']);

        // Filter by type
        $filters['type'] = 'domains';

        // Filter by price override
        $formatted_filters = [];
        $this->applyPriceOverrideFilter($filters, $formatted_filters);

        // Set service status
        $status = $filters['status'] ?? 'active';
        $client_id = $filters['client_id'] ?? null;
        $this->applyRedemptionFilter($status, $filters, $formatted_filters);

        return $this->Services->getListCount($client_id, $status, true, null, $filters, $formatted_filters);
    }

    /**
     * Returns the number of results available for the given status
     *
     * @param string $status The status value to select a count of ('active', 'canceled', 'pending', 'suspended')
     * @param array $filters A list of parameters to filter by, including:
     *
     *  - client_id The client ID (optional)
     *  - excluded_pricing_term The pricing term by which to exclude results (optional)
     *  - module_id The module ID on which to filter packages (optional)
     *  - pricing_period The pricing period for which to fetch services (optional)
     *  - package_id The package ID (optional)
     *  - package_name The (partial) name of the packages for which to fetch services (optional)
     *  - service_meta The (partial) value of meta data on which to filter services (optional)
     *  - status The status type of the services to fetch (optional, default 'active'):
     *    - active All active services
     *    - canceled All canceled services
     *    - pending All pending services
     *    - suspended All suspended services
     *    - in_review All services that require manual review before they may become pending
     *    - scheduled_cancellation All services scheduled to be canceled
     *    - all All active/canceled/pending/suspended/in_review
     *  - type The type of the services, it can be 'services', 'domains' or null for all (optional, default null)
     * @return int The number representing the total number of services for this client with that status
     */
    public function getStatusCount($status = 'active', array $filters = [])
    {
        Loader::loadModels($this, ['Services']);

        // Filter by type
        $filters['type'] = 'domains';

        // Filter by price override
        $formatted_filters = [];
        $this->applyPriceOverrideFilter($filters, $formatted_filters);

        // Set service status
        $status = $status ?? $filters['status'] ?? 'active';
        $client_id = $filters['client_id'] ?? null;
        $this->applyRedemptionFilter($status, $filters, $formatted_filters);

        unset($filters['status']);

        return $this->Services->getListCount($client_id, $status, true, null, $filters, $formatted_filters);
    }

    /**
     * Updates the registrar for an existing domain
     *
     * @param int $service_id The ID of the service associated to the domain
     * @param int $module_id The ID of the module of the new registrar
     * @return int The ID of the service, void on error
     */
    public function updateRegistrar($service_id, $module_id)
    {
        Loader::loadModels($this, ['Services', 'Packages', 'ModuleManager', 'Domains.DomainsTlds']);

        if (!($service = $this->Services->get($service_id))) {
            return;
        }

        if (!($module = $this->ModuleManager->get($module_id))) {
            return;
        }

        // Validate that the module is a registrar module
        if (!$this->validateRegistrarModule($module)) {
            return;
        }

        // Set service fields
        $service_fields = $this->Form->collapseObjectArray($service->fields, 'value', 'key');

        // Check if the new module supports the tld
        $tld = strstr($service_fields['domain'] ?? '', '.');
        $supported_tlds = $this->ModuleManager->moduleRpc($module_id, 'getTlds');

        if (!in_array($tld, $supported_tlds)) {
            $errors = [
                'error' => ['cycles' => Language::_('DomainsDomains.!error.unsupported_tld', true)]
            ];
            $this->Input->setErrors($errors);

            return;
        }

        // Check if a package exists for the given module
        $package = $this->DomainsTlds->getTldPackageByModuleId(
            $tld,
            $module_id,
            Configure::get('Blesta.company_id')
        );

        if ($package) {
            $package = $this->Packages->get($package->id);
        }

        // If a package doesn't exist for this TLD and the provided module, clone the default one
        if (empty($package)) {
            $package_id = $this->DomainsTlds->duplicate($tld, $module_id);
            $package = $this->Packages->get($package_id);
        }

        // Get the pricing from the amount of years
        $pricing = $this->DomainsTlds->getPricing(
            $package->id,
            $service->package_pricing->term,
            $service->package_pricing->currency
        );

        // Update service
        $vars = [
            'module_row_id' => $package->module_row ?? $service->module_row_id,
            'pricing_id' => $pricing->pricing_id ?? $service->pricing_id
        ];
        $this->Record->where('id', '=', $service_id)
            ->update('services', $vars);

        // Update service fields
        $fields = [
            ['key' => 'domain', 'value' => $service_fields['domain'] ?? ''],
            ['key' => 'ns1', 'value' => $service_fields['ns1'] ?? ''],
            ['key' => 'ns2', 'value' => $service_fields['ns2'] ?? ''],
            ['key' => 'ns3', 'value' => $service_fields['ns3'] ?? ''],
            ['key' => 'ns4', 'value' => $service_fields['ns4'] ?? '']
        ];

        $this->Record->from('service_fields')
            ->where('service_fields.service_id', '=', $service_id)
            ->delete();

        foreach ($fields as $field) {
            $field['service_id'] = $service_id;
            $this->Record->duplicate('service_fields.value', '=', $field['value'])
                ->insert('service_fields', $field);
        }

        // Trigger module
        $vars = array_intersect_key($service_fields, array_flip(['domain', 'ns1', 'ns2', 'ns3', 'ns4']));
        try {
            // Some registrar modules, like Logicboxes, are able to retrieve the remote service by the domain
            $this->ModuleManager->moduleRpc($module_id, 'editService', [$package, $service, $vars]);
        } catch (Throwable $e) {
            // Nothing to do
        }

        return $service_id;
    }

    /**
     * Renews a domain name
     *
     * @param int $service_id The id of the service where the domain belongs
     * @param int $years The number of years to renew the domain
     * @return int The ID of the invoice for the domain to be renewed
     */
    public function renewDomain($service_id, $years = 1)
    {
        Loader::loadModels($this, ['Services', 'ServiceChanges', 'Invoices', 'Packages']);

        // Get service
        $service = $this->Services->get($service_id);
        if (!$service) {
            return;
        }

        // Determine if the domain is pending of renewal
        $renewable_service = $this->Services->getRenewablePaidQuery()->
            where('service_invoices.service_id', '=', $service->id)->
            fetchAll();

        // Determine whether invoices for this service remain unpaid
        $unpaid_invoices = $this->Invoices->getAllWithService($service->id, $service->client_id, 'open');

        // Determine if this domain has pending service changes
        $service_changes = $this->ServiceChanges->getAll('pending', $service->id);

        // Disallow renew if the current service has not been paid, has pending service changes or is not active
        if (!empty($unpaid_invoices) || !empty($service_changes) || $service->status !== 'active' || !empty($renewable_service)) {
            $errors = [
                'error' => ['cycles' => Language::_('DomainsDomains.!error.invoices_renew_service', true)]
            ];
            $this->Input->setErrors($errors);

            return;
        }

        // Validate the TLD has a term for the amount of years to be renewed
        $package = $this->Packages->get($service->package->id);
        $pricings = $package->pricing;
        $terms = [];

        foreach ($pricings as $pricing) {
            if ($pricing->period == 'year') {
                $terms[$pricing->id] = $pricing->term;
            }
        }
        $terms_pricing = array_flip($terms);

        if (!in_array($years, $terms)) {
            $errors = [
                'error' => ['term' => Language::_('DomainsDomains.!error.invalid_term', true)]
            ];
            $this->Input->setErrors($errors);

            return;
        }

        // Create the invoice for these renewing services, by submitting $terms_pricing[$years] for the $pricing_id
        // parameter, we are also telling the Invoices model to update the pricing ID on the service
        $invoice_id = $this->Invoices->createRenewalFromService($service_id, 1, $terms_pricing[$years]);

        if (($errors = $this->Invoices->errors())) {
            $this->Input->setErrors($errors);

            return;
        }

        return $invoice_id;
    }

    /**
     * Updates the nameservers of a given domain name
     *
     * @param int $service_id The id of the service where the domain belongs
     * @param array $nameservers A list of name servers to assign (e.g. [ns1, ns2])
     */
    public function updateNameservers($service_id, array $nameservers)
    {
        Loader::loadModels($this, ['Services', 'ModuleManager']);

        // Get service
        $service = $this->Services->get($service_id);
        if (!$service) {
            return false;
        }

        // Get registrar module associated to the service
        $module_row = $this->ModuleManager->getRow($service->module_row_id ?? null);
        $module = $this->ModuleManager->get($module_row->module_id ?? null, false, false);

        if (empty($module)) {
            return false;
        }

        // Validate that the module is a registrar module
        if (!$this->validateRegistrarModule($module)) {
            return false;
        }

        // Get service domain name
        $service_name = $this->ModuleManager->moduleRpc($module->id, 'getServiceDomain', [$service], $module_row->id);

        // Update nameservers
        $params = [
            $service_name,
            $module_row->id,
            $nameservers
        ];
        $result = $this->ModuleManager->moduleRpc($module->id, 'setDomainNameservers', $params, $module_row->id);

        if (($errors = $this->ModuleManager->errors())) {
            $this->Input->setErrors($errors);

            return;
        }

        return $result;
    }

    /**
     * Get the nameservers for a given domain name
     *
     * @param int $service_id The id of the service to which the domain belongs
     */
    public function getNameservers($service_id)
    {
        Loader::loadModels($this, ['Services', 'ModuleManager']);

        // Get service
        $service = $this->Services->get($service_id);
        if (!$service) {
            return [];
        }

        // Get registrar module associated to the service
        $module_row = $this->ModuleManager->getRow($service->module_row_id ?? null);
        $module = $this->ModuleManager->get($module_row->module_id ?? null, false, false);

        if (empty($module)) {
            return [];
        }

        // Validate that the module is a registrar module
        if (!$this->validateRegistrarModule($module)) {
            return [];
        }

        // Fetch the nameservers from the cache, if they exist
        $cache = Cache::fetchCache(
            'nameservers_' . $service_id,
            Configure::get('Blesta.company_id') . DS . 'plugins' . DS . 'domains' . DS
        );

        if ($cache) {
            return safe_unserialize(base64_decode($cache));
        }

        // Get service domain name
        $service_name = $this->ModuleManager->moduleRpc($module->id, 'getServiceDomain', [$service], $module_row->id);

        // Fetch remote nameservers
        $params = [
            $service_name,
            $module_row->id
        ];
        $result = $this->ModuleManager->moduleRpc($module->id, 'getDomainNameservers', $params, $module_row->id);

        if (($errors = $this->ModuleManager->errors())) {
            $this->Input->setErrors($errors);

            return [];
        }

        $nameservers = [];
        foreach ($result ?? [] as $nameserver) {
            $nameservers[] = $nameserver['url'];
        }

        // If there are no remote nameservers, fetch locally stored nameservers
        $service_fields = $this->Form->collapseObjectArray($service->fields, 'value', 'key');
        for ($i = 1; $i <= 5; $i++) {
            if (!empty($service_fields['ns' . $i])) {
                $nameservers[] = $service_fields['ns' . $i];
            }
        }

        // Save nameservers on cache
        if (Configure::get('Caching.on') && is_writable(CACHEDIR) && !empty($nameservers)) {
            try {
                if (!file_exists(CACHEDIR . Configure::get('Blesta.company_id') . DS . 'plugins')) {
                    mkdir(CACHEDIR . Configure::get('Blesta.company_id') . DS . 'plugins');
                }

                Cache::writeCache(
                    'nameservers_' . $service_id,
                    base64_encode(serialize($nameservers)),
                    strtotime(Configure::get('Blesta.cache_length')) - time(),
                    Configure::get('Blesta.company_id') . DS . 'plugins' . DS . 'domains' . DS
                );
            } catch (\Throwable $e) {
                // Write to cache failed, so disable caching
                Configure::set('Caching.on', false);
            }
        }

        return $nameservers;
    }

    /**
     * Gets the domain registration date
     *
     * @param int $service_id The id of the service where the domain belongs
     * @param string $format The format to return the registration date in
     * @return string The domain registration date in UTC time in the given format
     * @see Services::get()
     */
    public function getRegistrationDate($service_id, $format = 'Y-m-d H:i:s')
    {
        if (!isset($this->Services)) {
            Loader::loadModels($this, ['Services']);
        }

        if (is_null($format)) {
            $format = 'Y-m-d H:i:s';
        }

        if (($service = $this->Services->get($service_id))) {
            // Check if there is a registration date locally saved
            $domain = $this->Record->select()
                ->from('domains_domains')
                ->where('service_id', '=', $service_id)
                ->fetch();
            $registration_date = $domain->registration_date ?? null;

            // Fetch the registration date from the cache, if they exist
            $cache = Cache::fetchCache(
                'registration_date_' . $service_id,
                Configure::get('Blesta.company_id') . DS . 'plugins' . DS . 'domains' . DS
            );

            if ($cache && empty($registration_date)) {
                $registration_date = base64_decode($cache);
            }

            // Get the registration date from the registrar
            if (empty($registration_date)) {
                if (!isset($this->ModuleManager)) {
                    Loader::loadModels($this, ['ModuleManager']);
                }

                try {
                    $registration_date = $this->ModuleManager->moduleRpc(
                        $service->package->module_id,
                        'getRegistrationDate',
                        [$service, $format],
                        $service->module_row_id ?? null
                    );
                } catch (\Throwable $e) {
                    // Nothing to do
                }
            }

            // Fallback to date added
            if (empty($registration_date)) {
                $registration_date = $service->date_added;
            }

            // Save registration date on cache
            if (Configure::get('Caching.on') && is_writable(CACHEDIR)) {
                try {
                    if (!file_exists(CACHEDIR . Configure::get('Blesta.company_id') . DS . 'plugins')) {
                        mkdir(CACHEDIR . Configure::get('Blesta.company_id') . DS . 'plugins');
                    }

                    Cache::writeCache(
                        'registration_date_' . $service_id,
                        base64_encode($registration_date),
                        strtotime(Configure::get('Blesta.cache_length')) - time(),
                        Configure::get('Blesta.company_id') . DS . 'plugins' . DS . 'domains' . DS
                    );
                } catch (\Throwable $e) {
                    // Write to cache failed, so disable caching
                    Configure::set('Caching.on', false);
                }
            }

            return $this->Date->format(
                $format,
                $registration_date
            );
        }

        return null;
    }

    /**
     * Gets the domain expiration date
     *
     * @param int $service_id The id of the service where the domain belongs
     * @param string $format The format to return the expiration date in
     * @return string The domain expiration date in UTC time in the given format
     * @see Services::get()
     */
    public function getExpirationDate($service_id, $format = 'Y-m-d H:i:s')
    {
        if (!isset($this->Services)) {
            Loader::loadModels($this, ['Services']);
        }

        if (is_null($format)) {
            $format = 'Y-m-d H:i:s';
        }

        if (($service = $this->Services->get($service_id))) {
            // Check if there is an expiration date locally saved
            $domain = $this->Record->select()
                ->from('domains_domains')
                ->where('service_id', '=', $service_id)
                ->fetch();
            $expiration_date = $domain->expiration_date ?? null;

            // Fetch the expiration date from the cache, if they exist
            $cache = Cache::fetchCache(
                'expiration_date_' . $service_id,
                Configure::get('Blesta.company_id') . DS . 'plugins' . DS . 'domains' . DS
            );

            if ($cache && empty($expiration_date)) {
                $expiration_date = base64_decode($cache);
            }

            // Get the expiration date from the registrar
            if (empty($expiration_date)) {
                if (!isset($this->ModuleManager)) {
                    Loader::loadModels($this, ['ModuleManager']);
                }

                try {
                    $expiration_date = $this->ModuleManager->moduleRpc(
                        $service->package->module_id,
                        'getExpirationDate',
                        [$service, $format],
                        $service->module_row_id ?? null
                    );
                } catch (\Throwable $e) {
                    // Nothing to do
                }
            }

            // Fallback to cancellation or renewal date
            if (empty($expiration_date)) {
                $expiration_date = $service->date_canceled ?? $service->date_renews;
            }

            // Save expiration date on cache
            if (Configure::get('Caching.on') && is_writable(CACHEDIR)) {
                try {
                    if (!file_exists(CACHEDIR . Configure::get('Blesta.company_id') . DS . 'plugins')) {
                        mkdir(CACHEDIR . Configure::get('Blesta.company_id') . DS . 'plugins');
                    }

                    Cache::writeCache(
                        'expiration_date_' . $service_id,
                        base64_encode($expiration_date),
                        strtotime(Configure::get('Blesta.cache_length')) - time(),
                        Configure::get('Blesta.company_id') . DS . 'plugins' . DS . 'domains' . DS
                    );
                } catch (\Throwable $e) {
                    // Write to cache failed, so disable caching
                    Configure::set('Caching.on', false);
                }
            }

            return $this->Date->format(
                $format,
                $expiration_date
            );
        }

        return null;
    }

    /**
     * Sets the registration date of a given domain
     *
     * @param int $service_id The ID of the service belonging to the domain
     * @param string $registration_date The registration date of the domain
     */
    public function setRegistrationDate($service_id, $registration_date)
    {
        $this->Record->duplicate('domains_domains.registration_date', '=', $registration_date)
            ->insert('domains_domains', ['service_id' => $service_id, 'registration_date' => $registration_date]);
    }

    /**
     * Sets the expiration date of a given domain
     *
     * @param int $service_id The ID of the service belonging to the domain
     * @param string $expiration_date The expiration date of the domain
     */
    public function setExpirationDate($service_id, $expiration_date)
    {
        $this->Record->duplicate('domains_domains.expiration_date', '=', $expiration_date)
            ->insert('domains_domains', ['service_id' => $service_id, 'expiration_date' => $expiration_date]);
    }

    /**
     * Flags a domain to be synchronized on the next Domain Synchronization task run
     *
     * @param int $service_id The ID of the service belonging to the domain
     */
    public function queueSync($service_id)
    {
        $this->Record->duplicate('domains_domains.awaiting_sync', '=', 1)
            ->insert('domains_domains', ['service_id' => $service_id, 'awaiting_sync' => 1]);
    }

    /**
     * Checks if a domain is available for registration
     *
     * @param string $domain The domain name to check
     * @return bool True if the domain is available for registration
     */
    public function checkAvailability($domain)
    {
        if (!isset($this->DomainsTlds)) {
            Loader::loadModels($this, ['Domains.DomainsTlds']);
        }
        if (!isset($this->ModuleManager)) {
            Loader::loadModels($this, ['ModuleManager']);
        }

        // Remove www from domain
        $domain = preg_replace('/^www\./i', '', $domain);

        // Get TLD from domain
        $tld = strstr($domain ?? '', '.');

        // Get TLD package
        $package = $this->DomainsTlds->getTldPackage($tld);
        if (empty($package)) {
            return false;
        }

        // Check availability with the registrar module
        $availability = false;
        try {
            $availability = $this->ModuleManager->moduleRpc(
                $package->module_id,
                'checkAvailability',
                [$domain, $package->module_row],
                $package->module_row
            );
        } catch (Throwable $e) {
            // Fallback to whois
            $whois = Iodev\Whois\Factory::get()->createWhois();
            $availability = $whois->isDomainAvailable($domain);
        }

        return $availability;
    }

    /**
     * Checks if a domain is available for transfer
     *
     * @param string $domain The domain name to check
     * @return bool True if the domain is available for transfer
     */
    public function checkTransferAvailability($domain)
    {
        if (!isset($this->DomainsTlds)) {
            Loader::loadModels($this, ['Domains.DomainsTlds']);
        }
        if (!isset($this->ModuleManager)) {
            Loader::loadModels($this, ['ModuleManager']);
        }

        // Remove www from domain
        $domain = preg_replace('/^www\./i', '', $domain);

        // Get TLD from domain
        $tld = strstr($domain ?? '', '.');

        // Get TLD package
        $package = $this->DomainsTlds->getTldPackage($tld);
        if (empty($package)) {
            return false;
        }

        // Check availability with the registrar module
        $availability = false;
        try {
            $availability = $this->ModuleManager->moduleRpc(
                $package->module_id,
                'checkTransferAvailability',
                [$domain, $package->module_row],
                $package->module_row
            );
        } catch (Throwable $e) {
            // Fallback to whois
            $whois = Iodev\Whois\Factory::get()->createWhois();
            $availability = !$whois->isDomainAvailable($domain);
        }

        return $availability;
    }

    /**
     * Checks if the given service is a domain managed by the domain manager
     *
     * @param int $service_id The ID of the service to evaluate
     * @return bool True if the service is a managed domain, false otherwise
     */
    public function isManagedDomain($service_id)
    {
        if (!isset($this->Companies)) {
            Loader::loadModels($this, ['Companies']);
        }
        if (!isset($this->Services)) {
            Loader::loadModels($this, ['Services']);
        }
        if (!isset($this->ModuleManager)) {
            Loader::loadModels($this, ['ModuleManager']);
        }

        // Validate if the service is being handled by the Domain Manager and the module type is registrar
        $package_group_id = $this->Companies->getSetting(Configure::get('Blesta.company_id'), 'domains_package_group');
        $service = $this->Services->get($service_id ?? null);
        $module = $this->ModuleManager->get($service->package->module_id ?? null, false, false);

        return $service
            && $module
            && $package_group_id->value == $service->package_group_id
            && $module->type == 'registrar';
    }

    /**
     * Moves an expired domain through the grace and redemption periods of its TLD. The fee of each period
     * is added to the domain's open renewal invoice, and once the redemption period ends the domain is
     * canceled and removed from that invoice
     *
     * @param int $service_id The ID of the domain service
     */
    public function processExpirationPeriod($service_id)
    {
        Loader::loadModels($this, ['Services', 'Domains.DomainsTlds']);

        $service = $this->Services->get($service_id);
        $domain = $this->Record->select()->from('domains_domains')->where('service_id', '=', $service_id)->fetch();

        // Domains that are canceled, or scheduled to be, are left to the cancellation, except those canceled at
        // the end of their redemption period that have yet to be removed from their invoice
        $active = $service && in_array($service->status, ['active', 'suspended']) && empty($service->date_canceled);
        $removing = $service && $service->status === 'canceled'
            && ($domain->expiration_period ?? null) === 'redemption';
        $invoice = ($active || $removing) ? $this->getOpenRenewalInvoice($service->id) : null;
        $tld = ($active || $removing) ? $this->getPackageTld($service->package->id) : null;

        // Only domains with an unpaid renewal for their expired term have a grace or redemption period. The
        // expiration date of a domain awaiting its sync with the registrar may be out of date
        $days = ($domain && !$domain->awaiting_sync && $domain->expiration_date && $invoice && $tld)
            ? $this->getDaysExpired($domain->expiration_date)
            : 0;
        $period_days = $tld ? $tld->grace_period_days + $tld->redemption_period_days : 0;

        if ($days < 1 || (!$active && $days <= $period_days)) {
            $this->setExpirationPeriod($service_id, null);
            return;
        }

        $fees = $this->DomainsTlds->getFees($tld->tld, $tld->company_id);
        $grace_price = (float) ($fees[$invoice->currency]->grace_period_price ?? 0);
        $redemption_price = (float) ($fees[$invoice->currency]->redemption_period_price ?? 0);

        if ($days <= $tld->grace_period_days) {
            if ($domain->expiration_period === null && $this->addInvoiceFee($invoice, $service_id, $grace_price)) {
                $this->setExpirationPeriod($service_id, 'grace');
            }
        } elseif ($days <= $period_days) {
            // The redemption price replaces the grace price
            $fee = $redemption_price - ($domain->expiration_period === 'grace' ? $grace_price : 0);

            if ($domain->expiration_period !== 'redemption' && $this->addInvoiceFee($invoice, $service_id, $fee)) {
                $this->setExpirationPeriod($service_id, 'redemption');
            }
        } else {
            // Cancel the domain before removing it from the invoice, so it can't be renewed once the invoice closes
            if ($active) {
                $this->Services->cancel($service_id, ['date_canceled' => date('c'), 'use_module' => 'false']);

                if ($this->Services->errors()) {
                    return;
                }
            }

            // Keep the redemption period until the domain is removed from the invoice, so a failure is retried
            $this->setExpirationPeriod($service_id, $this->removeRenewal($service, $invoice->id) ? null : 'redemption');
        }
    }

    /**
     * Fetches the latest open renewal invoice of a service
     *
     * @param int $service_id The ID of the service
     * @return stdClass|null The invoice, or null if the service has no open renewal invoice
     */
    private function getOpenRenewalInvoice($service_id)
    {
        Loader::loadModels($this, ['Invoices', 'ServiceInvoices']);

        $renewal_invoice = null;
        foreach ($this->ServiceInvoices->getAll($service_id, null, 'renewal') as $service_invoice) {
            $invoice = $this->Invoices->get($service_invoice->invoice_id);

            if (
                $invoice
                && $invoice->date_closed === null
                && in_array($invoice->status, ['active', 'proforma'])
                && (!$renewal_invoice || $invoice->id > $renewal_invoice->id)
            ) {
                $renewal_invoice = $invoice;
            }
        }

        return $renewal_invoice;
    }

    /**
     * Fetches the TLD of a package, whether it is the primary package of the TLD or not
     *
     * @param int $package_id The ID of the package
     * @return stdClass|false The TLD, or false if the package does not belong to a TLD
     */
    private function getPackageTld($package_id)
    {
        return $this->Record->select(['domains_tlds.*'])
            ->from('domains_tlds')
            ->leftJoin('domains_packages', 'domains_packages.tld_id', '=', 'domains_tlds.id', false)
            ->open()
                ->where('domains_tlds.package_id', '=', $package_id)
                ->orWhere('domains_packages.package_id', '=', $package_id)
            ->close()
            ->fetch();
    }

    /**
     * Calculates the number of whole days since a domain expired, in the company's timezone
     *
     * @param string $expiration_date The UTC expiration date of the domain
     * @return int The number of days since the domain expired, 0 or less if it has not expired
     */
    private function getDaysExpired($expiration_date)
    {
        $timezone = new DateTimeZone(Configure::get('Blesta.company_timezone') ?: 'UTC');
        $expires = (new DateTime($expiration_date, new DateTimeZone('UTC')))->setTimezone($timezone)->setTime(0, 0);
        $today = (new DateTime('now', $timezone))->setTime(0, 0);

        return (int) $expires->diff($today)->format('%r%a');
    }

    /**
     * Sets the grace or redemption period a domain is in
     *
     * @param int $service_id The ID of the domain service
     * @param string|null $period The period ('grace' or 'redemption'), null if none
     */
    private function setExpirationPeriod($service_id, $period)
    {
        $this->Record->where('service_id', '=', $service_id)
            ->update('domains_domains', ['expiration_period' => $period]);
    }

    /**
     * Adds a fee to the price of a domain on its renewal invoice
     *
     * @param stdClass $invoice The renewal invoice
     * @param int $service_id The ID of the domain service
     * @param float $fee The fee to add
     * @return bool True if the fee was added, false otherwise
     */
    private function addInvoiceFee($invoice, $service_id, $fee)
    {
        if ($fee == 0) {
            return true;
        }

        // Add the fee to the first line of the domain, and re-save the rest of the lines as they are
        $vars = ['lines' => []];
        $added = false;
        foreach ($invoice->line_items as $line_item) {
            $line = array_merge((array) $line_item, ['tax' => !empty($line_item->taxes)]);

            if (!$added && $line_item->service_id == $service_id) {
                $line['amount'] = $line_item->amount + ($fee / max(1, $line_item->qty));
                $added = true;
            }

            $vars['lines'][] = $line;
        }

        return $added && $this->editInvoice($invoice, $vars);
    }

    /**
     * Removes the unpaid renewal of a canceled domain. The domain is removed from its renewal invoice, voiding
     * the invoice if nothing else remains, and its renew date is moved back to the end of its paid term
     *
     * @param stdClass $service The domain service, as it was before being canceled
     * @param int $invoice_id The ID of the renewal invoice
     * @return bool True if the renewal was removed, false if the invoice could not be updated
     */
    private function removeRenewal($service, $invoice_id)
    {
        Loader::loadModels($this, ['Invoices', 'ServiceInvoices']);

        // The invoice may already have been voided or updated when the domain was canceled
        $invoice = $this->Invoices->get($invoice_id);
        $service_lines = array_filter(
            $invoice->line_items ?? [],
            function ($line_item) use ($service) {
                return $line_item->service_id == $service->id;
            }
        );
        $is_open = $invoice && $invoice->date_closed === null && in_array($invoice->status, ['active', 'proforma']);

        if ($is_open && !empty($service_lines)) {
            // Void the invoice if it only bills for this domain (late fees aside)
            $can_void = true;
            foreach ($invoice->line_items as $line_item) {
                $late_fee = $this->Record->select()->from('invoice_late_fees')
                    ->where('invoice_id', '=', $invoice->id)
                    ->where('invoice_line_id', '=', $line_item->id)
                    ->fetch();

                if (!$late_fee && $line_item->service_id != $service->id) {
                    $can_void = false;
                    break;
                }
            }

            $vars = [
                'note_private' => (empty($invoice->note_private) ? '' : $invoice->note_private . "\n\n")
                    . Language::_('DomainsDomains.!note_private.redemption_ended', true, $service->name ?? $service->id)
            ];

            if ($can_void) {
                $vars['status'] = 'void';
            } else {
                // Remove the domain's lines, and re-save the rest of the lines as they are
                foreach ($invoice->line_items as $line_item) {
                    $vars['lines'][] = $line_item->service_id == $service->id
                        ? ['id' => $line_item->id]
                        : array_merge((array) $line_item, ['tax' => !empty($line_item->taxes)]);
                }
            }

            if (!$this->editInvoice($invoice, $vars)) {
                return false;
            }
        }

        // Remove the renewal, and move the renew date back to the end of the paid term
        $this->ServiceInvoices->delete($service->id, $invoice_id, 'renewal');
        $this->ServiceInvoices->delete($service->id, $invoice_id, 'change');

        if (!empty($service->date_paid_through)) {
            $this->Record->where('id', '=', $service->id)->update(
                'services',
                ['date_renews' => $service->date_paid_through, 'date_paid_through' => null]
            );
        }

        return true;
    }

    /**
     * Updates an invoice, unapplying its payments while it changes since an invoice with payments may not be
     * updated. The payments are reapplied afterwards, up to the amount due, unless the invoice was voided
     *
     * @param stdClass $invoice The invoice to update
     * @param array $vars The fields to update (see Invoices::edit())
     * @return bool True if the invoice was updated, false otherwise
     */
    private function editInvoice($invoice, array $vars)
    {
        Loader::loadModels($this, ['Invoices', 'Transactions']);

        $applied = [];
        foreach ($this->Transactions->getApplied(null, $invoice->id) as $transaction) {
            $applied[$transaction->id] = $transaction->applied_amount;
            $this->Transactions->unapply($transaction->id, [$invoice->id]);
        }

        $vars += ['status' => $invoice->status];
        if ($vars['status'] !== 'void') {
            $vars += ['delivery' => $this->getUnsentDelivery($invoice)];
        }

        $this->Invoices->edit($invoice->id, $vars);
        $updated = !$this->Invoices->errors();

        // Voided invoices leave the payments as credit
        $edited_invoice = $this->Invoices->get($invoice->id);
        $due = $edited_invoice->status === 'void' ? 0 : $edited_invoice->due;
        foreach ($applied as $transaction_id => $amount) {
            if ($due <= 0) {
                break;
            }

            $apply_amount = min($due, $amount);
            $due -= $apply_amount;
            $this->Transactions->apply(
                $transaction_id,
                ['date' => date('c'), 'amounts' => [['invoice_id' => $invoice->id, 'amount' => $apply_amount]]]
            );
        }

        return $updated;
    }

    /**
     * Fetches the delivery methods of an invoice that have not been sent yet, which Invoices::edit() would remove
     *
     * @param stdClass $invoice The invoice
     * @return array A list of unsent delivery methods
     */
    private function getUnsentDelivery($invoice)
    {
        $methods = [];
        foreach ($invoice->delivery ?? [] as $delivery) {
            if ($delivery->date_sent === null) {
                $methods[] = $delivery->method;
            }
        }

        return $methods;
    }

    /**
     * Converts the "redemption" status into a filter on the domains in their redemption period
     *
     * @param string $status The status to filter by (modified by reference)
     * @param array $filters The filters array (modified by reference)
     * @param array $formatted_filters The formatted filters array (modified by reference)
     */
    private function applyRedemptionFilter(&$status, array &$filters, array &$formatted_filters)
    {
        if ($status !== 'redemption') {
            return;
        }

        $service_ids = array_column(
            $this->Record->select(['domains_domains.service_id'])->from('domains_domains')
                ->innerJoin('services', 'services.id', '=', 'domains_domains.service_id', false)
                ->where('domains_domains.expiration_period', '=', 'redemption')
                ->where('services.status', 'in', ['active', 'suspended'])
                ->where('services.date_canceled', '=', null)
                ->fetchAll(),
            'service_id'
        );

        $formatted_filters['services'][] = ['column' => 'id', 'operator' => 'in', 'value' => $service_ids ?: [0]];
        $status = 'all';
        $filters['status'] = 'all';
    }

    /**
     * Applies price override filter to the given filters arrays
     *
     * @param array $filters The filters array (modified by reference)
     * @param array $formatted_filters The formatted filters array (modified by reference)
     */
    private function applyPriceOverrideFilter(array &$filters, array &$formatted_filters)
    {
        if (isset($filters['price_override'])) {
            switch ($filters['price_override']) {
                case 'override':
                    $formatted_filters['services'][] = [
                        'column' => 'override_price',
                        'operator' => '>=',
                        'value' => 0
                    ];
                    break;
                case 'no_override':
                    $formatted_filters['services.override_price'] = null;
                    break;
            }
            unset($filters['price_override']);
        }
    }

    /**
     * Validates that a module is a registrar module
     *
     * @param stdClass $module The module object to validate
     * @return bool True if valid registrar module, false otherwise
     */
    private function validateRegistrarModule($module)
    {
        if ($module->type != 'registrar') {
            $errors = [
                'module_id' => ['invalid' => Language::_('DomainsDomains.!error.module_not_registrar', true)]
            ];
            $this->Input->setErrors($errors);
            return false;
        }
        return true;
    }
}
