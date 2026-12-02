<?php

declare(strict_types=1);

namespace Tests\Architecture\Larastan;

use PhpParser\Node;
use PHPStan\Rules\Rule;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PhpParser\Node\Expr\FuncCall;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Forbids Laravel global helpers in application code in favour of explicit facades and classes.
 *
 * @implements Rule<FuncCall>
 */
final class RestrictedHelpersRule implements Rule
{
    /** @var array<string, string> */
    public const array GLOBAL_HELPERS = [
        'auth' => 'use Illuminate\Support\Facades\Auth; instead',
        'cache' => 'use Illuminate\Support\Facades\Cache; instead',
        'collect' => 'use Collection::make() instead',
        'config' => 'use Illuminate\Support\Facades\Config; instead',
        'dispatch' => 'use JobClassName::dispatch() instead',
        'event' => 'use EventClassName::dispatch() instead',
        'info' => 'use Log::info() instead',
        'logger' => 'use Illuminate\Support\Facades\Log; instead',
        'request' => 'inject Illuminate\Http\Request instead',
        'validator' => 'use Illuminate\Support\Facades\Validator; instead',
    ];

    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->name instanceof Name) {
            return [];
        }

        $helper = $node->name->toLowerString();

        if (! array_key_exists($helper, self::GLOBAL_HELPERS)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('%s() | %s', $helper, self::GLOBAL_HELPERS[$helper]))
                ->identifier('architecture.restrictedHelper')
                ->build(),
        ];
    }
}
