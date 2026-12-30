<?php

declare(strict_types=1);

namespace Nowo\PasswordPolicyBundle\DependencyInjection;

use Nowo\PasswordPolicyBundle\Model\ExpiryFlashStrategy;
use Nowo\PasswordPolicyBundle\Model\ExpiryFlashThrottleStorageType;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Configuration definition for the Password Policy Bundle.
 *
 * This class defines the structure and default values for the bundle configuration.
 */
final class Configuration implements ConfigurationInterface
{
    /**
     * The configuration alias for this bundle.
     */
    public const ALIAS = 'nowo_password_policy';

    private const DEFAULT_PASSWORD_FIELD = 'password';

    public const DEFAULT_PASSWORD_HISTORY_FIELD = 'passwordHistory';

    public const DEFAULT_PASSWORDS_TO_REMEMBER = 3;

    private const DEFAULT_EXPIRY_LISTENER_PRIORITY = 0;

    private const DEFAULT_EXPIRY_DAYS = 90;

    private const DEFAULT_ERROR_MSG = [
        'title'   => self::ALIAS . '.title',
        'message' => self::ALIAS . '.message',
    ];

    private const DEFAULT_ERROR_TYPE = 'error';

    private const DEFAULT_FLASH_INTERVAL_MINUTES = 30;

    private const DEFAULT_FLASH_THROTTLE_CACHE_TTL = 86400;

    /**
     * Generates the configuration tree builder.
     *
     * @return TreeBuilder The tree builder with the complete configuration structure
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::ALIAS);
        $rootNode    = $treeBuilder->getRootNode();

        // @formatter:off
        $rootNode->fixXmlConfig('entity')
          ->children()
            ->arrayNode('entities')
              ->useAttributeAsKey('class')
              ->cannotBeEmpty()
              ->isRequired()
              ->info('Configuration for entities that implement HasPasswordPolicyInterface (or, with history_listener: false, any subject class). Each class can have its own password policy settings.')
              ->arrayPrototype()
                ->addDefaultsIfNotSet()
                ->children()
                  ->scalarNode('password_field')
                    ->defaultValue(self::DEFAULT_PASSWORD_FIELD)
                    ->treatNullLike(self::DEFAULT_PASSWORD_FIELD)
                    ->info('The name of the password field in the entity. This field will be monitored for changes to track password history.')
                  ->end()
                  ->scalarNode('password_history_field')
                    ->defaultValue(self::DEFAULT_PASSWORD_HISTORY_FIELD)
                    ->treatNullLike(self::DEFAULT_PASSWORD_HISTORY_FIELD)
                    ->info('The name of the password history collection field in the entity. This should be a OneToMany or ManyToMany relationship to a PasswordHistoryInterface entity.')
                  ->end()
                  ->integerNode('passwords_to_remember')
                    ->min(0)
                    ->defaultValue(self::DEFAULT_PASSWORDS_TO_REMEMBER)
                    ->treatNullLike(self::DEFAULT_PASSWORDS_TO_REMEMBER)
                    ->info('The maximum number of previous passwords to keep in history. When this limit is exceeded, the oldest passwords are automatically removed.')
                  ->end()
                  ->integerNode('expiry_days')
                    ->defaultValue(self::DEFAULT_EXPIRY_DAYS)
                    ->treatNullLike(self::DEFAULT_EXPIRY_DAYS)
                    ->info('Number of days after which a password expires. After this period, users will be notified or redirected to change their password.')
                  ->end()
                  ->scalarNode('reset_password_route_name')
                    ->isRequired()
                    ->info('Route name used as fallback for password reset (required). When redirect_on_expiry is enabled, URLs are generated with this name unless reset_password_route_pattern resolves another name.')
                  ->end()
                  ->scalarNode('reset_password_route_pattern')
                    ->defaultNull()
                    ->info('Optional pattern (glob with * and ?, or PCRE wrapped in the same delimiter e.g. ~^app_reset~). When set, the bundle picks the first registered route name matching the pattern in alphabetical order; if none match, reset_password_route_name is used.')
                  ->end()
                  ->arrayNode('notified_routes')
                    ->scalarPrototype()->end()
                    ->info('Route names or patterns where expiry is enforced (same matching rules as excluded_notified_routes). Empty means no notified routes.')
                  ->end()
                  ->arrayNode('excluded_notified_routes')
                    ->scalarPrototype()->end()
                    ->info('Route names or patterns excluded from expiry checks (literals, globs, or delimited PCRE). If the current route matches any entry, expiry handling is skipped.')
                  ->end()
                  ->booleanNode('detect_password_extensions')
                    ->defaultFalse()
                    ->info('If true, detects when a new password is an extension of an old password (e.g., "password123" is an extension of "password"). This helps prevent users from simply adding numbers or characters to their old passwords.')
                  ->end()
                  ->integerNode('extension_min_length')
                    ->defaultValue(4)
                    ->info('Minimum length of the base password to consider for extension detection. Only passwords longer than this value will be checked for extensions. Default is 4.')
                  ->end()
                  ->booleanNode('history_listener')
                    ->defaultTrue()
                    ->info('Record the password history in the Doctrine onFlush listener (default). Set false to record it yourself through PasswordHistoryRecorderInterface (e.g. a class that is not a HasPasswordPolicyInterface entity); the listener then neither writes history nor stamps passwordChangedAt for this class.')
                  ->end()
                  ->booleanNode('password_change_lock')
                    ->defaultTrue()
                    ->info('REQ-RUNTIME-003: with the history listener, lock the subject row inside the flush and fail it with PasswordChangeConflictException (a lock conflict: 409 CONFLICT_001 with transaction-doctrine\'s bundle) when another request changed the stored password after this one loaded it. Without it the later of two concurrent changes overwrites the first, whose password never reaches the history. Set false to keep the pre-1.14 behaviour.')
                  ->end()
                ->end()
              ->end()
            ->end()
            ->arrayNode('expiry_listener')
              ->addDefaultsIfNotSet()
              ->info('Configuration for the password expiry event listener that checks for expired passwords on each request.')
              ->children()
                ->integerNode('priority')
                  ->defaultValue(self::DEFAULT_EXPIRY_LISTENER_PRIORITY)
                  ->treatNullLike(self::DEFAULT_EXPIRY_LISTENER_PRIORITY)
                  ->info('Priority of the expiry listener. Higher values mean the listener runs earlier. Default is 0.')
                ->end()
                ->scalarNode('lock_route')
                  ->info('(Deprecated) Route to redirect when password is expired. Use redirect_on_expiry and reset_password_route_name instead.')
                ->end()
                ->booleanNode('redirect_on_expiry')
                  ->defaultFalse()
                  ->info('If true, automatically redirects users to the reset_password_route_name when their password expires. If false, only shows a flash message without redirecting.')
                ->end()
                ->enumNode('flash_strategy')
                  ->values(ExpiryFlashStrategy::values())
                  ->defaultValue(ExpiryFlashStrategy::ALWAYS)
                  ->info('Controls how often the expiry flash is added: always (every locked request after the flash was consumed), once_per_session, interval, or never.')
                ->end()
                ->integerNode('flash_interval_minutes')
                  ->defaultValue(self::DEFAULT_FLASH_INTERVAL_MINUTES)
                  ->min(1)
                  ->info('Minutes between expiry flash messages when flash_strategy is interval. Default is 30.')
                ->end()
                ->enumNode('flash_throttle_storage')
                  ->values(ExpiryFlashThrottleStorageType::values())
                  ->defaultValue(ExpiryFlashThrottleStorageType::SESSION)
                  ->info('Where to store expiry flash throttle state for once_per_session and interval. Use cache (Redis/Memcached via cache.app) for FrankenPHP workers or Kubernetes multi-pod.')
                ->end()
                ->scalarNode('flash_throttle_cache_service')
                  ->defaultValue('cache.app')
                  ->info('Symfony cache pool service id used when flash_throttle_storage is cache. Point to a Redis or Memcached adapter (framework.cache.app).')
                ->end()
                ->integerNode('flash_throttle_cache_ttl')
                  ->defaultValue(self::DEFAULT_FLASH_THROTTLE_CACHE_TTL)
                  ->min(60)
                  ->info('TTL in seconds for cache-backed throttle entries. For once_per_session, align with session lifetime (default 86400).')
                ->end()
                ->scalarNode('flash_throttle_storage_service')
                  ->defaultNull()
                  ->info('Optional custom service id implementing ExpiryFlashThrottleStorageInterface. When set, flash_throttle_storage is ignored.')
                ->end()
                ->arrayNode('error_msg')
                  ->addDefaultsIfNotSet()
                  ->info('Configuration for error messages displayed when password expires.')
                  ->children()
                    ->variableNode('text')
                      ->defaultValue(self::DEFAULT_ERROR_MSG)
                      ->treatNullLike(self::DEFAULT_ERROR_MSG)
                      ->info('Error message text. Can be a string or an array with "title" and "message" keys. Supports translation keys.')
                    ->end()
                    ->scalarNode('type')
                      ->defaultValue(self::DEFAULT_ERROR_TYPE)
                      ->treatNullLike(self::DEFAULT_ERROR_TYPE)
                      ->info('Flash message type. Common values: "error", "warning", "info", "success". This determines the CSS class and styling of the flash message.')
                    ->end()
                  ->end()
                ->end()
              ->end()
            ->end()
            ->scalarNode('log_level')
              ->defaultValue('info')
              ->info('Logging level for password policy events. Valid values: "debug", "info", "notice", "warning", "error". All password policy events (expiry detection, password changes, reuse attempts) will be logged at this level.')
            ->end()
            ->booleanNode('enable_logging')
              ->defaultTrue()
              ->info('Enable or disable logging for password policy events. When enabled, important events like password expiry, password changes, and reuse attempts will be logged using Symfony Logger.')
            ->end()
            ->booleanNode('expire_when_never_changed')
              ->defaultFalse()
              ->info('Treat a null passwordChangedAt as an expired password (fail closed). Back-fill existing rows before enabling it. New entities get passwordChangedAt on creation. The default becomes true in 2.0.')
            ->end()
            ->booleanNode('enable_cache')
              ->defaultFalse()
              ->info('Enable caching for password expiry checks. When enabled, expiry status is cached per user to improve performance. Cache is automatically invalidated when password changes.')
            ->end()
            ->scalarNode('cache_ttl')
              ->defaultValue(3600)
              ->info('Cache time-to-live in seconds. Default is 3600 (1 hour). Only used when enable_cache is true.')
            ->end()
            ->arrayNode('personal_data')
              ->info('GDPR erasure and export. With nowo-tech/user-kit-bundle installed, the `password_history` eraser and export section register automatically.')
              ->addDefaultsIfNotSet()
              ->children()
                ->booleanNode('enabled')
                  ->defaultTrue()
                  ->info('Register the UserKit eraser and export provider when UserKit is installed. Set false when your application already erases and exports the password history.')
                ->end()
                ->scalarNode('subject_resolver')
                  ->defaultNull()
                  ->info('Optional service id implementing PasswordPolicyPersonalDataSubjectResolverInterface (the password policy subjects of a UserKit user). Default: the bundle subject resolver.')
                ->end()
              ->end()
            ->end()
          ->end();
        // @formatter:on

        return $treeBuilder;
    }
}
