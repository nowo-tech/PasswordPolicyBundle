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

/**
 * `%env(nowo_password_policy_remember:NAME)%`: `passwords_to_remember` given as an environment variable. Same rules as a
 * literal: not set (null, empty text) is the default and the value is a number, 0 or more. Anything else is an error,
 * never "remember none".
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
        if (!is_numeric($value) || (int) $value < 0) {
            throw new RuntimeException(sprintf('"%s.entities.*.passwords_to_remember" must be a number, 0 or more: check the environment variable "%s".', Configuration::ALIAS, $name));
        }

        return (int) $value;
    }

    public static function getProvidedTypes(): array
    {
        return [self::PREFIX => 'int'];
    }
}
