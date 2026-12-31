<?php

declare(strict_types=1);

namespace Nowo\PasswordPolicyBundle\Tests\Integration;

use DateTimeImmutable;
use Nowo\PasswordPolicyBundle\EventListener\PasswordEntityListener;
use Nowo\PasswordPolicyBundle\History\PasswordHistoryRepositoryInterface;
use Nowo\PasswordPolicyBundle\Model\PasswordPolicySubject;
use Nowo\PasswordPolicyBundle\Service\PasswordExpiryService;
use Nowo\PasswordPolicyBundle\Service\PasswordHistoryService;
use Nowo\PasswordPolicyBundle\Service\PasswordPolicyConfigurationService;
use Nowo\PasswordPolicyBundle\Service\PasswordPolicyService;
use Nowo\PasswordPolicyBundle\Subject\PasswordReuseCheckerInterface;
use Nowo\PasswordPolicyBundle\Tests\Integration\Kernel\KernelUser;
use Nowo\PasswordPolicyBundle\Tests\Integration\Kernel\PasswordPolicyTestKernel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\EnvNotFoundException;
use Symfony\Component\DependencyInjection\Exception\RuntimeException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Validator\Validator\ValidatorInterface;

use function assert;
use function password_hash;
use function restore_error_handler;
use function set_error_handler;
use function sprintf;
use function str_contains;
use function strtolower;

use const E_USER_DEPRECATED;
use const PASSWORD_BCRYPT;

/**
 * Options written as `%env(...)%` on a real kernel (compiled and dumped, debug off): the value counts at run time.
 */
final class PasswordPolicyKernelEnvVariablesTest extends TestCase
{
    private const NUMBER = '%env(int:NOWO_TEST_VALUE)%';

    private const OPTIONAL = '%env(int:default::NOWO_TEST_VALUE)%';

    protected function setUp(): void
    {
        self::clear();
    }

    protected function tearDown(): void
    {
        self::setVariable(null);
        self::clear();
    }

    /**
     * @return iterable<string, array{mixed, string|null, int}>
     */
    public static function limits(): iterable
    {
        yield 'literal' => [5, null, 5];
        yield 'literal 0' => [0, null, 0];
        yield 'literal null' => [null, null, 3];
        yield 'variable' => [self::NUMBER, '5', 5];
        yield 'variable 0' => [self::NUMBER, '0', 0];
        yield 'variable, whole number with decimals' => [self::NUMBER, '5.0', 5];
        yield 'variable, empty' => [self::NUMBER, '', 3];
        yield 'variable with default:' => [self::OPTIONAL, '5', 5];
        yield 'variable with default:, not defined' => [self::OPTIONAL, null, 3];
    }

    #[DataProvider('limits')]
    public function testPasswordsToRememberIsTheSameInEveryService(mixed $option, ?string $value, int $expected): void
    {
        self::setVariable($value);

        self::assertSame([$expected, $expected, $expected], self::limitsOf(self::container(['passwords_to_remember' => $option])));
    }

    public function testPasswordsToRememberFollowsTheVariableAtRunTime(): void
    {
        foreach (['5' => 5, '12' => 12] as $value => $expected) {
            self::setVariable((string) $value);
            self::assertSame([$expected, $expected, $expected], self::limitsOf(self::container(['passwords_to_remember' => self::NUMBER])));
        }
    }

    public function testARememberedPasswordIsRefusedWithAVariable(): void
    {
        self::setVariable('5');
        $user = new KernelUser();
        $user->addPasswordHistory(KernelUser::historyEntry(password_hash('Old-password1', PASSWORD_BCRYPT, ['cost' => 4])));
        $user->plainPassword = 'Old-password1';
        $validator           = self::container(['passwords_to_remember' => self::NUMBER])->get('validator');
        self::assertInstanceOf(ValidatorInterface::class, $validator);

        self::assertCount(1, $validator->validate($user));
    }

    #[TestWith([self::NUMBER, 'five'])]
    #[TestWith([self::OPTIONAL, 'five'])]
    #[TestWith([self::NUMBER, '0.5'])]
    #[TestWith([self::NUMBER, '-0.5'])]
    #[TestWith([self::NUMBER, '-1.5'])]
    #[TestWith([self::NUMBER, '1e-3'])]
    #[TestWith([self::NUMBER, '1e30'])]
    #[TestWith([self::NUMBER, '1e999'])]
    public function testAnUnusableValueIsAnErrorAndNotNone(string $option, string $value): void
    {
        self::setVariable($value);
        $container = self::container(['passwords_to_remember' => $option]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('passwords_to_remember" must be a whole number');
        $container->get(PasswordPolicyService::class);
    }

    public function testAVariableThatDoesNotExistIsAnError(): void
    {
        $this->expectException(EnvNotFoundException::class);
        self::container(['passwords_to_remember' => self::NUMBER])->get(PasswordPolicyService::class);
    }

    /**
     * Every service reads the variable, and the message comes once per container.
     */
    #[TestWith([self::NUMBER, 'NOWO_TEST_VALUE'])]
    #[TestWith([self::OPTIONAL, 'default::NOWO_TEST_VALUE'])]
    public function testAVariableBelowZeroIsDeprecated(string $option, string $variable): void
    {
        self::setVariable('-1');
        $message = sprintf('Since nowo-tech/password-policy-bundle 1.14.2: "nowo_password_policy.entities.*.passwords_to_remember" below 0 (environment variable "%s") is deprecated and version 2.0 will refuse it. Set 0 to compare with no earlier password; 0 also deletes the stored password history of each user at the next password change.', $variable);

        self::assertSame([$message], self::deprecations(['passwords_to_remember' => $option]));
        self::setVariable('0');
        self::assertSame([], self::deprecations(['passwords_to_remember' => $option]));
    }

    public function testALiteralBelowZeroIsDeprecated(): void
    {
        self::assertSame([
            sprintf('Since nowo-tech/password-policy-bundle 1.14.2: "nowo_password_policy.entities.%s.passwords_to_remember" below 0 is deprecated and version 2.0 will refuse it. Write 0 to compare with no earlier password; 0 also deletes the stored password history of each user at the next password change.', KernelUser::class),
        ], self::deprecations(['passwords_to_remember' => -1]));
        self::clear();
        self::assertSame([], self::deprecations(['passwords_to_remember' => 0]));
    }

    /**
     * The checks compare with none of the old passwords; the cleanup removes the oldest entry only.
     */
    #[TestWith([-1])]
    #[TestWith([self::NUMBER])]
    #[TestWith([self::OPTIONAL])]
    public function testANumberBelowZeroKeepsItsResult(int|string $option): void
    {
        self::setVariable('-1');
        $container = self::container(['passwords_to_remember' => $option]);
        self::assertSame([-1, -1, -1], self::limitsOf($container));

        $hash  = password_hash('Old-password1', PASSWORD_BCRYPT, ['cost' => 4]);
        $user  = new KernelUser();
        $older = KernelUser::historyEntry($hash)->setCreatedAt(new DateTimeImmutable('-60 days'));
        $newer = KernelUser::historyEntry($hash);
        $user->addPasswordHistory($newer);
        $user->addPasswordHistory($older);
        $user->plainPassword = 'Old-password1';
        $validator           = $container->get('validator');
        self::assertInstanceOf(ValidatorInterface::class, $validator);
        self::assertCount(0, $validator->validate($user));

        $history = $container->get(PasswordHistoryRepositoryInterface::class);
        $checker = $container->get(PasswordReuseCheckerInterface::class);
        self::assertInstanceOf(PasswordHistoryRepositoryInterface::class, $history);
        self::assertInstanceOf(PasswordReuseCheckerInterface::class, $checker);
        $history->add(KernelUser::class, '7', $hash, new DateTimeImmutable('-30 days'));
        self::assertNull($checker->findReuse('Old-password1', new PasswordPolicySubject(KernelUser::class, '7')));

        self::assertSame([$older], (new PasswordHistoryService())->getHistoryItemsForCleanup($user, -1));
    }

    public function testExpireWhenNeverChangedFollowsTheVariable(): void
    {
        foreach (['0' => false, '1' => true, '' => false] as $value => $expected) {
            self::setVariable((string) $value);
            $container = self::container([], ['expire_when_never_changed' => '%env(bool:NOWO_TEST_VALUE)%']);
            self::assertSame($expected, self::read($container, PasswordExpiryService::class, 'expireWhenNeverChanged'), sprintf('"%s"', $value));
        }
    }

    /**
     * @return array{mixed, mixed, mixed} the validator's service, the Doctrine listener, the subject checker
     */
    private static function limitsOf(ContainerInterface $container): array
    {
        $limits = self::read($container, PasswordPolicyService::class, 'historyLimits');
        self::assertIsArray($limits);
        $settings = $container->get(PasswordPolicyConfigurationService::class);
        self::assertInstanceOf(PasswordPolicyConfigurationService::class, $settings);

        return [
            $limits[KernelUser::class],
            self::read($container, PasswordEntityListener::class, 'historyLimit', 'nowo_password_policy.entity_listener.' . strtolower(str_replace('\\', '_', KernelUser::class))),
            $settings->getEntityConfiguration(KernelUser::class, 'passwords_to_remember'),
        ];
    }

    /**
     * @param class-string $class
     * @param string|null $id service id (default: the class)
     */
    private static function read(ContainerInterface $container, string $class, string $property, ?string $id = null): mixed
    {
        return (new ReflectionProperty($class, $property))->getValue($container->get($id ?? $class));
    }

    /**
     * Services of a fresh kernel. The container is built once per test and configuration, then read from its dump.
     *
     * @param array<string, mixed> $entity
     * @param array<string, mixed> $config
     */
    private static function container(array $entity, array $config = []): ContainerInterface
    {
        $kernel = new PasswordPolicyTestKernel([], $entity, $config);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        assert($container instanceof ContainerInterface);

        return $container;
    }

    /**
     * @param array<string, mixed> $entity
     *
     * @return list<string> deprecations of this bundle triggered by a build and by the services that read the limit
     */
    private static function deprecations(array $entity): array
    {
        $messages = [];
        // @phpstan-ignore frankenphp.worker.noSetErrorExceptionHandler (restored below)
        set_error_handler(static function (int $level, string $message) use (&$messages): bool {
            if (str_contains($message, 'password-policy-bundle')) {
                $messages[] = $message;
            }

            return true;
        }, E_USER_DEPRECATED);
        try {
            self::limitsOf(self::container($entity));
        } finally {
            restore_error_handler();
        }

        return $messages;
    }

    private static function clear(): void
    {
        (new Filesystem())->remove(sys_get_temp_dir() . '/nowo-password-policy-test-kernel');
    }

    private static function setVariable(?string $value): void
    {
        $_ENV['NOWO_TEST_VALUE'] = $value; // @phpstan-ignore frankenphp.worker.noEnvMutation
    }
}
