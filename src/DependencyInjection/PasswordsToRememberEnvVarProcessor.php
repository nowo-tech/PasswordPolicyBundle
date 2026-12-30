<?php

declare(strict_types=1);

namespace Nowo\PasswordPolicyBundle\DependencyInjection;

use Closure;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\EnvVarProcessorInterface;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;
use Symfony\Component\DependencyInjection\ParameterBag\EnvPlaceholderParameterBag;

use function in_array;
use function is_numeric;
use function is_string;
use function preg_replace;
use function sprintf;
use function trim;

use const E_USER_DEPRECATED;

/**
 * `%env(nowo_password_policy_remember:NAME)%`: `passwords_to_remember` given as an environment variable. Same rules as a
 * literal: not set (null, empty text) is the default, the value is a whole number, and a number below 0 is deprecated.
 * Anything else is an error, never "remember none".
 */
final class PasswordsToRememberEnvVarProcessor implements EnvVarProcessorInterface
{
    private const PREFIX = 'nowo_password_policy_remember';

    /**
     * The option as it is, or, when it is an environment variable, the same variable read by this processor.
     */
    public static function protect(ContainerBuilder $container, mixed $value): mixed
    {
        $bag = $container->getParameterBag();
        if (!is_string($value) || !$bag instanceof EnvPlaceholderParameterBag) {
            return $value;
        }

        foreach ($bag->getEnvPlaceholders() as $variable => $placeholders) {
            if (!in_array($value, $placeholders, true)) {
                continue;
            }
            // Counts the variable as used: the option itself reaches no service.
            $container->resolveEnvPlaceholders($value);
            $container->register(self::class, self::class)->addTag('container.env_var_processor');

            return '%env(' . self::PREFIX . ':' . preg_replace('/^int:/', '', (string) $variable) . ')%';
        }

        return $value;
    }

    public function getEnv(string $prefix, string $name, Closure $getEnv): int
    {
        $value = $getEnv($name);
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return Configuration::DEFAULT_PASSWORDS_TO_REMEMBER;
        }
        // `5.0` and `1e1` are whole numbers; `0.5` must not become 0, which deletes the history.
        if (!is_numeric($value) || (float) $value !== (float) (int) $value) {
            throw new RuntimeException(sprintf('"%s.entities.*.passwords_to_remember" must be a whole number: check the environment variable "%s".', Configuration::ALIAS, $name));
        }

        $limit = (int) $value;
        if ($limit < 0) {
            // The container keeps the value, so this runs once per container and variable.
            @trigger_error(sprintf('Since nowo-tech/password-policy-bundle 1.14.2: "%s.entities.*.passwords_to_remember" below 0 (environment variable "%s") is deprecated and version 2.0 will refuse it. Set 0 to compare with no earlier password; 0 also deletes the stored password history of each user at the next password change.', Configuration::ALIAS, $name), E_USER_DEPRECATED);
        }

        return $limit;
    }

    public static function getProvidedTypes(): array
    {
        return [self::PREFIX => 'int'];
    }
}
