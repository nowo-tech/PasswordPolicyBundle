<?php

declare(strict_types=1);

namespace Nowo\PasswordPolicyBundle\DependencyInjection;

use Exception;
use Nowo\PasswordPolicyBundle\Concurrency\StoredPasswordLock;
use Nowo\PasswordPolicyBundle\EventListener\PasswordEntityListener;
use Nowo\PasswordPolicyBundle\EventListener\PasswordExpiryListener;
use Nowo\PasswordPolicyBundle\EventListener\PasswordPolicyWorkerBoundaryListener;
use Nowo\PasswordPolicyBundle\Exceptions\ConfigurationException;
use Nowo\PasswordPolicyBundle\History\DoctrinePasswordHistoryRepository;
use Nowo\PasswordPolicyBundle\History\PasswordHistoryRecorder;
use Nowo\PasswordPolicyBundle\Model\ExpiryFlashThrottleStorageType;
use Nowo\PasswordPolicyBundle\Model\HasPasswordPolicyInterface;
use Nowo\PasswordPolicyBundle\Model\PasswordExpiryConfiguration;
use Nowo\PasswordPolicyBundle\PersonalData\PasswordPolicyPersonalDataEraser;
use Nowo\PasswordPolicyBundle\PersonalData\PasswordPolicyPersonalDataEraserInterface;
use Nowo\PasswordPolicyBundle\PersonalData\PasswordPolicyPersonalDataExporterInterface;
use Nowo\PasswordPolicyBundle\PersonalData\PasswordPolicyPersonalDataSubjectResolverInterface;
use Nowo\PasswordPolicyBundle\PersonalData\UserKit\PasswordHistoryUserKitEraser;
use Nowo\PasswordPolicyBundle\PersonalData\UserKit\PasswordHistoryUserKitExportProvider;
use Nowo\PasswordPolicyBundle\Service\ExpiryFlash\CacheExpiryFlashThrottleStorage;
use Nowo\PasswordPolicyBundle\Service\ExpiryFlash\SessionExpiryFlashThrottleStorage;
use Nowo\PasswordPolicyBundle\Service\PasswordExpiryService;
use Nowo\PasswordPolicyBundle\Service\PasswordExpiryServiceInterface;
use Nowo\PasswordPolicyBundle\Service\PasswordPolicyConfigurationService;
use Nowo\PasswordPolicyBundle\Service\PasswordPolicyService;
use Nowo\PasswordPolicyBundle\Subject\CurrentPasswordPolicySubjectProviderInterface;
use Nowo\PasswordPolicyBundle\Subject\PasswordPolicySubjectResolverInterface;
use Nowo\PasswordPolicyBundle\Subject\PasswordReuseCheckerInterface;
use Nowo\PasswordPolicyBundle\Validator\PasswordPolicyValidator;
use Nowo\UserKitBundle\PersonalData\PersonalDataEraserInterface as UserKitPersonalDataEraserInterface;
use Psr\Clock\ClockInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\Argument\IteratorArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;

use function array_map;
use function in_array;
use function interface_exists;
use function is_int;
use function is_string;
use function sprintf;
use function str_contains;
use function strlen;
use function trigger_error;
use function trim;

use const E_USER_DEPRECATED;

/**
 * Dependency injection extension for the Password Policy Bundle.
 *
 * This extension loads the bundle configuration and registers all necessary services,
 * including entity listeners and the password expiry listener.
 */
final class PasswordPolicyExtension extends Extension
{
    /**
     * Loads the bundle configuration and registers services.
     *
     * @param array<int, array<string, mixed>> $configs The configuration array
     * @param ContainerBuilder $containerBuilder The container builder
     *
     * @throws Exception If configuration is invalid
     */
    public function load(array $configs, ContainerBuilder $containerBuilder): void
    {
        $yamlFileLoader = new YamlFileLoader(
            $containerBuilder,
            new FileLocator(__DIR__ . '/../Resources/config'),
        );

        $yamlFileLoader->load('services.yml');

        $configuration = new Configuration();
        $config        = $this->processConfiguration($configuration, $configs);
        foreach ($config['entities'] as $entityClass => $settings) {
            if (is_int($settings['passwords_to_remember']) && $settings['passwords_to_remember'] < 0) {
                @trigger_error(sprintf('Since nowo-tech/password-policy-bundle 1.14.2: "%s.entities.%s.passwords_to_remember" below 0 is deprecated and version 2.0 will refuse it. Write 0 to compare with no earlier password; 0 also deletes the stored password history of each user at the next password change.', Configuration::ALIAS, $entityClass), E_USER_DEPRECATED);
            }
            $config['entities'][$entityClass]['passwords_to_remember'] = PasswordsToRememberEnvVarProcessor::protect($containerBuilder, $settings['passwords_to_remember']);
        }

        $flashThrottleStorage = $this->registerFlashThrottleStorage($containerBuilder, $config);
        $this->addExpiryListener($containerBuilder, $config, $flashThrottleStorage);
        $this->configureValidator($containerBuilder, $config);

        // Register configuration service and populate it with entity configurations
        $this->registerConfigurationService($containerBuilder, $config);

        // Validate duplicate routes across entities
        $this->validateDuplicateRoutes($config['entities']);

        $definition = $containerBuilder->getDefinition(PasswordExpiryService::class);

        // Configure cache for PasswordExpiryService. Optional services are referenced with
        // NULL_ON_INVALID_REFERENCE: load() runs on an isolated container, so has() is always false here.
        $definition->setArgument('$cache', $this->optionalReference('cache.app'));
        $definition->setArgument('$cacheEnabled', $config['enable_cache'] ?? false);
        $definition->setArgument('$cacheTtl', $config['cache_ttl'] ?? 3600);
        $definition->setArgument('$clock', new Reference(ClockInterface::class, ContainerBuilder::IGNORE_ON_INVALID_REFERENCE));
        $definition->setArgument('$router', $this->optionalReference('router'));
        $definition->setArgument('$expireWhenNeverChanged', $config['expire_when_never_changed'] ?? false);
        $definition->setArgument('$subjectProvider', new Reference(CurrentPasswordPolicySubjectProviderInterface::class));

        $entityListeners = [];
        foreach ($config['entities'] as $entityClass => $settings) {
            if (!class_exists($entityClass)) {
                throw new ConfigurationException(sprintf('Entity class %s not found', $entityClass));
            }

            // Validate reset_password_route_name is not empty
            if (empty($settings['reset_password_route_name'])) {
                throw new ConfigurationException(sprintf('reset_password_route_name is required for entity %s', $entityClass));
            }

            // Validate notified_routes are strings
            if (!empty($settings['notified_routes'])) {
                foreach ($settings['notified_routes'] as $route) {
                    if (!is_string($route) || ($route === '' || $route === '0')) {
                        throw new ConfigurationException(sprintf('Invalid notified_route for entity %s: routes must be non-empty strings', $entityClass));
                    }
                    $this->validateRoutePatternSyntax($route, $entityClass, 'notified_routes');
                }
            }

            // Validate excluded_notified_routes are strings
            if (!empty($settings['excluded_notified_routes'])) {
                foreach ($settings['excluded_notified_routes'] as $route) {
                    if (!is_string($route) || ($route === '' || $route === '0')) {
                        throw new ConfigurationException(sprintf('Invalid excluded_notified_route for entity %s: routes must be non-empty strings', $entityClass));
                    }
                    $this->validateRoutePatternSyntax($route, $entityClass, 'excluded_notified_routes');
                }
            }

            $resetPattern = $settings['reset_password_route_pattern'] ?? null;
            if (!in_array($resetPattern, [null, '', '0'], true)) {
                if (!is_string($resetPattern)) {
                    throw new ConfigurationException(sprintf('reset_password_route_pattern for entity %s must be a string', $entityClass));
                }
                $this->validateRoutePatternSyntax($resetPattern, $entityClass, 'reset_password_route_pattern');
            }

            if ($settings['history_listener'] ?? true) {
                $listenerId        = $this->addEntityListener($containerBuilder, $entityClass, $settings, $config);
                $entityListeners[] = new Reference($listenerId, ContainerInterface::IGNORE_ON_UNINITIALIZED_REFERENCE);
            }

            $passwordExpiryConfig = $containerBuilder->register(
                'password_expiry_configuration.' . $entityClass,
                PasswordExpiryConfiguration::class,
            );
            $passwordExpiryConfig->setArguments([
                $entityClass,
                $settings['expiry_days'],
                $settings['notified_routes'] ?? [],
                $settings['excluded_notified_routes'] ?? [],
                $settings['reset_password_route_name'],
                $settings['reset_password_route_pattern'] ?? null,
                // history_listener: false lets a plain domain class be configured (checked through subjects only).
                !($settings['history_listener'] ?? true),
            ]);

            $definition->addMethodCall('addEntity', [$passwordExpiryConfig]);
        }

        // REQ-RUNTIME-002: clear the listeners' per-flush state at the request / message / console boundaries. A lazy
        // iterator of IGNORE_ON_UNINITIALIZED references: a boundary never builds a listener.
        $containerBuilder->register(PasswordPolicyWorkerBoundaryListener::class, PasswordPolicyWorkerBoundaryListener::class)
            ->setArgument('$flushState', new IteratorArgument($entityListeners))
            ->setArgument('$managerRegistry', $this->optionalReference('doctrine'))
            ->addTag('kernel.event_subscriber');

        $this->configurePorts($containerBuilder, $config);
        $this->configurePersonalData($containerBuilder, $config, $flashThrottleStorage);

        if ($containerBuilder->hasDefinition(PasswordPolicyService::class)) {
            $containerBuilder->getDefinition(PasswordPolicyService::class)->setArgument(
                '$historyLimits',
                array_map(static fn (array $settings): mixed => $settings['passwords_to_remember'], $config['entities']),
            );
        }
    }

    /**
     * Registers the password expiry listener service.
     *
     * @param array<string, mixed> $config The configuration array
     *
     * @return Definition The service definition for the password expiry listener
     */
    private function addExpiryListener(ContainerBuilder $containerBuilder, array $config, ?Reference $flashThrottleStorage = null): Definition
    {
        // Get or create the service definition (it should already exist from services.yml)
        if (!$containerBuilder->hasDefinition(PasswordExpiryListener::class)) {
            $definition = $containerBuilder->register(PasswordExpiryListener::class)
              ->setAutowired(false)
              ->setAutoconfigured(false);
        } else {
            $definition = $containerBuilder->getDefinition(PasswordExpiryListener::class)
              ->setAutowired(false)
              ->setAutoconfigured(false);
        }

        // Set all arguments explicitly
        $definition
          ->addTag('kernel.event_listener', [
              'event'    => 'kernel.request',
              'priority' => $config['expiry_listener']['priority'],
          ])
          ->setArguments([
              new Reference(PasswordExpiryServiceInterface::class), // $passwordExpiryService
              new Reference('security.token_storage'), // $tokenStorage
              new Reference('request_stack'), // $requestStack
              new Reference('router'), // $urlGenerator
              new Reference('translator'), // $translator
              $config['expiry_listener']['error_msg']['type'], // $errorMessageType
              $config['expiry_listener']['error_msg']['text'], // $errorMessage
              $flashThrottleStorage ?? $this->registerFlashThrottleStorage($containerBuilder, $config), // $flashThrottleStorage
              $config['expiry_listener']['redirect_on_expiry'] ?? false, // $redirectOnExpiry
              $config['expiry_listener']['flash_strategy'] ?? 'always', // $flashStrategy
              $config['expiry_listener']['flash_interval_minutes'] ?? 30, // $flashIntervalMinutes
              $this->optionalReference('logger'), // $logger (optional)
              $config['enable_logging'] ?? true, // $enableLogging
              $config['log_level'] ?? 'info', // $logLevel
              $this->optionalReference('event_dispatcher'), // $eventDispatcher (optional)
              new Reference(ClockInterface::class, ContainerBuilder::IGNORE_ON_INVALID_REFERENCE), // $clock (optional, REQ-DI-001)
              new Reference(CurrentPasswordPolicySubjectProviderInterface::class), // $subjectProvider (since 1.12.0)
          ]);

        return $definition;
    }

    /**
     * @param array<string, mixed> $config
     */
    private function registerFlashThrottleStorage(ContainerBuilder $containerBuilder, array $config): Reference
    {
        $expiryListenerConfig = $config['expiry_listener'] ?? [];
        $customService        = $expiryListenerConfig['flash_throttle_storage_service'] ?? null;

        // Services defined by the application or other bundles are invisible here (load() runs on an isolated
        // container), so has() cannot validate them: a plain Reference lets the compiled container report a
        // missing service id instead.
        if (is_string($customService) && $customService !== '') {
            return new Reference($customService);
        }

        $storageType = $expiryListenerConfig['flash_throttle_storage'] ?? ExpiryFlashThrottleStorageType::SESSION;

        if ($storageType === ExpiryFlashThrottleStorageType::CACHE) {
            $cacheServiceId = $expiryListenerConfig['flash_throttle_cache_service'] ?? 'cache.app';

            $serviceId = 'nowo_password_policy.expiry_flash_throttle_storage.cache';
            $containerBuilder->register($serviceId, CacheExpiryFlashThrottleStorage::class)
                ->setArguments([
                    new Reference($cacheServiceId),
                    $expiryListenerConfig['flash_throttle_cache_ttl'] ?? 86400,
                ]);

            return new Reference($serviceId);
        }

        $serviceId = 'nowo_password_policy.expiry_flash_throttle_storage.session';
        $containerBuilder->register($serviceId, SessionExpiryFlashThrottleStorage::class)
            ->setArguments([new Reference('request_stack')]);

        return new Reference($serviceId);
    }

    /**
     * Validates that there are no duplicate routes across different entities.
     *
     * @param array<string, array<string, mixed>> $entities The entities configuration
     *
     * @throws ConfigurationException If duplicate routes are found
     */
    private function validateDuplicateRoutes(array $entities): void
    {
        $resetRouteMap    = [];
        $notifiedRouteMap = [];

        foreach ($entities as $entityClass => $settings) {
            // Validate reset_password_route_name uniqueness
            $resetRoute = $settings['reset_password_route_name'] ?? null;
            if ($resetRoute) {
                if (isset($resetRouteMap[$resetRoute])) {
                    throw new ConfigurationException(sprintf('Duplicate reset_password_route_name "%s" found in entities %s and %s. Each entity must have a unique reset password route.', $resetRoute, $resetRouteMap[$resetRoute], $entityClass));
                }
                $resetRouteMap[$resetRoute] = $entityClass;
            }

            // Check notified_routes for duplicates (warn but allow if properly excluded)
            $notifiedRoutes = $settings['notified_routes'] ?? [];
            foreach ($notifiedRoutes as $route) {
                if ($this->isRouteEntryPatternLike($route)) {
                    continue;
                }

                if (isset($notifiedRouteMap[$route]) && $notifiedRouteMap[$route] !== $entityClass) {
                    // Check if the route is excluded in the other entity
                    $otherEntityClass      = $notifiedRouteMap[$route];
                    $otherExcludedRoutes   = $entities[$otherEntityClass]['excluded_notified_routes'] ?? [];
                    $currentExcludedRoutes = $settings['excluded_notified_routes'] ?? [];

                    // Only throw error if route is not excluded in both entities
                    if (!in_array($route, $otherExcludedRoutes) && !in_array($route, $currentExcludedRoutes)) {
                        throw new ConfigurationException(sprintf('Duplicate notified_route "%s" found in entities %s and %s. Either use unique routes per entity or add the route to excluded_notified_routes in both entities.', $route, $otherEntityClass, $entityClass));
                    }
                }
                $notifiedRouteMap[$route] = $entityClass;
            }
        }
    }

    /**
     * Registers a Doctrine entity listener for password history management.
     *
     * @param array<string, mixed> $settings The entity configuration settings
     * @param array<string, mixed> $config The full configuration array
     *
     * @throws ConfigurationException If the entity class does not implement HasPasswordPolicyInterface
     *
     * @return string The service id of the entity listener
     */
    private function addEntityListener(
        ContainerBuilder $containerBuilder,
        string $entityClass,
        array $settings,
        array $config
    ): string {
        if (!is_a($entityClass, HasPasswordPolicyInterface::class, true)) {
            throw new ConfigurationException(sprintf("Entity %s doesn't implement %s interface", $entityClass, HasPasswordPolicyInterface::class));
        }

        $snakeClass = strtolower(str_replace('\\', '_', $entityClass));
        $definition = $containerBuilder->autowire(
            'nowo_password_policy.entity_listener.' . $snakeClass,
            PasswordEntityListener::class,
        );

        $definition->addTag('doctrine.event_listener', ['event' => 'onFlush']);
        $definition->addTag('doctrine.event_listener', ['event' => 'postFlush']);
        $definition->addTag('kernel.reset', ['method' => 'reset']);
        if ($settings['password_change_lock'] ?? true) {
            // REQ-RUNTIME-003: compare-and-set of the password change inside the host's flush.
            $definition->addTag('doctrine.event_listener', ['event' => 'preUpdate']);
            $definition->setArgument('$storedPasswordLock', new Definition(StoredPasswordLock::class));
        }

        $definition->setArgument('$passwordField', $settings['password_field']);
        $definition->setArgument('$passwordHistoryField', $settings['password_history_field']);
        $definition->setArgument('$historyLimit', $settings['passwords_to_remember']);
        $definition->setArgument('$entityClass', $entityClass);
        $definition->setArgument('$logger', $this->optionalReference('logger'));
        $definition->setArgument('$enableLogging', $config['enable_logging'] ?? true);
        $definition->setArgument('$logLevel', $config['log_level'] ?? 'info');
        $definition->setArgument('$eventDispatcher', $this->optionalReference('event_dispatcher'));
        $definition->setArgument('$passwordExpiryService', new Reference(PasswordExpiryServiceInterface::class));
        $definition->setArgument('$clock', new Reference(ClockInterface::class, ContainerBuilder::IGNORE_ON_INVALID_REFERENCE));

        return 'nowo_password_policy.entity_listener.' . $snakeClass;
    }

    /**
     * Wires the DDD ports (history repository, recorder, subject resolver, reuse checker) with the bundle settings.
     *
     * @param array<string, mixed> $config The configuration array
     */
    private function configurePorts(ContainerBuilder $containerBuilder, array $config): void
    {
        if ($containerBuilder->hasDefinition(DoctrinePasswordHistoryRepository::class)) {
            $containerBuilder->getDefinition(DoctrinePasswordHistoryRepository::class)->setArgument(
                '$historyFields',
                array_map(static fn (array $settings): string => (string) $settings['password_history_field'], $config['entities']),
            );
        }

        if ($containerBuilder->hasDefinition(PasswordHistoryRecorder::class)) {
            $containerBuilder->getDefinition(PasswordHistoryRecorder::class)
                ->setArgument('$configService', new Reference(PasswordPolicyConfigurationService::class))
                ->setArgument('$eventDispatcher', $this->optionalReference('event_dispatcher'))
                ->setArgument('$clock', new Reference(ClockInterface::class, ContainerBuilder::IGNORE_ON_INVALID_REFERENCE))
                ->setArgument('$logger', $this->optionalReference('logger'))
                ->setArgument('$enableLogging', $config['enable_logging'] ?? true)
                ->setArgument('$logLevel', $config['log_level'] ?? 'info');
        }
    }

    /**
     * GDPR ports (always) and, with UserKit installed and personal_data.enabled, the UserKit `password_history`
     * eraser and export provider.
     *
     * @param array<string, mixed> $config The configuration array
     */
    private function configurePersonalData(ContainerBuilder $containerBuilder, array $config, Reference $flashThrottleStorage): void
    {
        if ($containerBuilder->hasDefinition(PasswordPolicyPersonalDataEraser::class)) {
            $containerBuilder->getDefinition(PasswordPolicyPersonalDataEraser::class)
                ->setArgument('$flashThrottleStorage', $flashThrottleStorage)
                ->setArgument('$eventDispatcher', $this->optionalReference('event_dispatcher'))
                ->setArgument('$logger', $this->optionalReference('logger'));
        }

        $personalData = $config['personal_data'] ?? [];
        $resolver     = $personalData['subject_resolver'] ?? null;
        if (is_string($resolver) && $resolver !== '') {
            $containerBuilder->setAlias(PasswordPolicyPersonalDataSubjectResolverInterface::class, $resolver);
        }

        if (!($personalData['enabled'] ?? true) || $config['entities'] === [] || !interface_exists(UserKitPersonalDataEraserInterface::class)) {
            return;
        }

        $arguments = ['$subjects' => new Reference(PasswordPolicyPersonalDataSubjectResolverInterface::class)];
        $containerBuilder->register(PasswordHistoryUserKitEraser::class, PasswordHistoryUserKitEraser::class)
            ->setArguments(['$eraser' => new Reference(PasswordPolicyPersonalDataEraserInterface::class)] + $arguments)
            ->addTag('nowo_user_kit.personal_data.eraser', ['priority' => PasswordHistoryUserKitEraser::PRIORITY]);
        $containerBuilder->register(PasswordHistoryUserKitExportProvider::class, PasswordHistoryUserKitExportProvider::class)
            ->setArguments(['$exporter' => new Reference(PasswordPolicyPersonalDataExporterInterface::class)] + $arguments)
            ->addTag('nowo_user_kit.personal_data.export_provider', ['priority' => PasswordHistoryUserKitExportProvider::PRIORITY]);
    }

    /**
     * Configures the PasswordPolicyValidator service with logging parameters.
     *
     * @param array<string, mixed> $config The configuration array
     */
    private function configureValidator(ContainerBuilder $containerBuilder, array $config): void
    {
        if (!$containerBuilder->hasDefinition(PasswordPolicyValidator::class)) {
            return;
        }

        $definition = $containerBuilder->getDefinition(PasswordPolicyValidator::class);

        // Add logging parameters (will override if already set via autowiring)
        $definition->setArgument('$logger', $this->optionalReference('logger'));
        $definition->setArgument('$enableLogging', $config['enable_logging'] ?? true);
        $definition->setArgument('$logLevel', $config['log_level'] ?? 'info');
        $definition->setArgument('$eventDispatcher', $this->optionalReference('event_dispatcher'));
        $definition->setArgument('$configService', new Reference(PasswordPolicyConfigurationService::class));
        $definition->setArgument('$clock', new Reference(ClockInterface::class, ContainerBuilder::IGNORE_ON_INVALID_REFERENCE));
        $definition->setArgument('$subjectResolver', new Reference(PasswordPolicySubjectResolverInterface::class));
        $definition->setArgument('$reuseChecker', new Reference(PasswordReuseCheckerInterface::class));
    }

    /**
     * Registers the password policy configuration service and populates it with entity configurations.
     *
     * @param array<string, mixed> $config The configuration array
     */
    private function registerConfigurationService(ContainerBuilder $containerBuilder, array $config): void
    {
        $definition = $containerBuilder->register(
            PasswordPolicyConfigurationService::class,
            PasswordPolicyConfigurationService::class,
        );

        // Populate the service with entity configurations
        foreach ($config['entities'] as $entityClass => $settings) {
            $entityConfig = [
                'detect_password_extensions' => $settings['detect_password_extensions'] ?? false,
                'extension_min_length'       => $settings['extension_min_length'] ?? 4,
                'passwords_to_remember'      => $settings['passwords_to_remember'],
            ];
            $definition->addMethodCall('setEntityConfiguration', [$entityClass, $entityConfig]);
        }
    }

    /**
     * Reference to a service owned by another bundle: injected when it exists in the final container, null otherwise.
     *
     * Never decide with has() inside load(): extensions are loaded on an isolated container that does not
     * contain other bundles' services, so has() would always be false and drop the dependency.
     */
    private function optionalReference(string $id): Reference
    {
        return new Reference($id, ContainerInterface::NULL_ON_INVALID_REFERENCE);
    }

    /**
     * Returns the extension alias.
     *
     * @return string The extension alias
     */
    public function getAlias(): string
    {
        return Configuration::ALIAS;
    }

    /**
     * Validates delimited PCRE patterns used in route entries (same rules as RouteNameMatcher).
     *
     * @throws ConfigurationException When the pattern is not valid PCRE
     */
    private function validateRoutePatternSyntax(string $value, string $entityClass, string $fieldLabel): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }

        $len = strlen($value);
        if ($len < 3) {
            return;
        }

        $first = $value[0];
        if (in_array($first, ['~', '#', '/'], true) && $value[$len - 1] === $first && @preg_match($value, '') === false) {
            throw new ConfigurationException(sprintf('Invalid PCRE pattern in %s for entity %s', $fieldLabel, $entityClass));
        }
    }

    /**
     * Whether the configuration entry is a glob or regex (not validated as duplicate literal across entities).
     */
    private function isRouteEntryPatternLike(string $route): bool
    {
        $route = trim($route);
        if ($route === '') {
            return false;
        }

        $len   = strlen($route);
        $first = $route[0];
        if ($len >= 3 && in_array($first, ['~', '#', '/'], true) && $route[$len - 1] === $first) {
            return true;
        }

        return str_contains($route, '*') || str_contains($route, '?');
    }
}
