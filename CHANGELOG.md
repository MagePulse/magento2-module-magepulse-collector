
## [0.1.3](https://github.com/MagePulse/magento2-module-magepulse-collector/compare/v0.1.2...v0.1.3) (2026-12-25)


### Bug Fixes

* define the ACL resource used by the Collector config section ([fc6d155](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/fc6d155915da55bd444f2defd4b81872e7014d1e))
* keep development files out of the Composer dist ([0ae49ca](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/0ae49caa070bf560250df08bfb745557c70aaef3))
* return a JSON error on any failure and cache the retrieve response for 5 minutes ([9a810ee](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/9a810ee426143b1c7241d898f5a3a49ed61c4cca))
* treat a corrupt cached response as a cache miss ([9155f34](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/9155f34953854904dc640670f46e71af1a89c785))

## [0.1.2](https://github.com/MagePulse/magento2-module-magepulse-collector/compare/v0.1.1...v0.1.2) (2026-12-25)


### Bug Fixes

* declare the PHP 7.4 minimum in composer.json ([dfcd416](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/dfcd4163fb4b38d71a1c91ab204fb21d85d4cca5))
* Handle JSON serialization errors in collector data processing ([f881def](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/f881def218c6db515d0732da1d0c3045186a0f25))
* keep the payload when a single optional collector fails ([5d6820d](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/5d6820d05f3be4172bb77520dd4e1970c23fa174))
* report stock two-factor auth as enabled when the config value is unset ([58edbdf](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/58edbdf412a67f17023cc4ea8d8e26c8c3ea8909))
* Update nonce generation to use SODIUM_CRYPTO_BOX_NONCEBYTES ([666497b](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/666497ba12ca136b3873978e8b3e5819c26e50d3))

## [0.1.1](https://github.com/MagePulse/magento2-module-magepulse-collector/compare/v0.1.0...v0.1.1) (2026-04-11)


### Bug Fixes

* Update magepulse/magento2-module-core dependency to allow any version ([98cab0f](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/98cab0f84062088dbb3a98389eb2fed78348612b))

# [0.1.0](https://github.com/MagePulse/magento2-module-magepulse-collector/compare/v0.0.5...v0.1.0) (2026-04-11)


### Bug Fixes

* Add configuration check in Index class and error handling in response ([d926582](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/d926582b710d6d17f548cb40aceeb805c346c452))
* Add logging for exception handling in PluginModel ([ec42672](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/ec426725621010ff4946348eab3bd516f6cd9379))
* Enhance key management by zeroing sensitive data in Key class ([f29df9d](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/f29df9d931e1b1fd6d838e9d612604a0276c1092))


### Features

* Add additional data collectors for admin, cache, cron, and security ([e20513f](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/e20513f5a12e1199787a642a16a7ced6a20e3f19))
* Add health-check endpoint for MagePulse collector ([7aa112b](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/7aa112bec27bf4208d19ca3e98dc05acbffdf004))

## [0.0.5](https://github.com/MagePulse/magento2-module-magepulse-collector/compare/v0.0.4...v0.0.5) (2025-05-22)


### Bug Fixes

* Add module sequence dependency for MagePulse_Core in module.xml ([8ead4df](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/8ead4df711a2d7cbcf543c933a507a343f365244))
* Added missing application state to MagentoModel Collector. ([f4b77e6](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/f4b77e65cb331ae9acffc300e618eb5d3b793e9d))

## [0.0.4](https://github.com/MagePulse/magento2-module-magepulse-collector/compare/v0.0.3...v0.0.4) (2025-05-22)


### Bug Fixes

* Update action versions in workflows and enhance module data retrieval ([1ba3000](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/1ba3000828d0a440eb5b1e9fac920d758f4b6ae6))

## [0.0.3](https://github.com/MagePulse/magento2-module-magepulse-collector/compare/78b95e59fc91f5d63f2eb2a7585926ea963f48a4...v0.0.3) (2024-04-19)


### Bug Fixes

* Admin field comments updated to make more sense to users ([7be0d35](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/7be0d35c8095f40cae215292f6515bce5ada6cc6))
* Fix for PHP 7.4 ([93f7c2a](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/93f7c2a6716e78dc42bebb43446bf827d47e9271))
* Fixed the encryptor to use correct sodium_crypto_box function ([78b95e5](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/78b95e59fc91f5d63f2eb2a7585926ea963f48a4))
* Public key system.xml field is now disabled by default to stop users updating it ([a38f34f](https://github.com/MagePulse/magento2-module-magepulse-collector/commit/a38f34f54f3349a89ce7596dfb351242f102cedf))
