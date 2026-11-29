<?php
/**
 * This code is licensed under the BSD 3-Clause License.
 *
 * Copyright (c) 2017, Maks Rafalko
 * All rights reserved.
 *
 * Redistribution and use in source and binary forms, with or without
 * modification, are permitted provided that the following conditions are met:
 *
 * * Redistributions of source code must retain the above copyright notice, this
 *   list of conditions and the following disclaimer.
 *
 * * Redistributions in binary form must reproduce the above copyright notice,
 *   this list of conditions and the following disclaimer in the documentation
 *   and/or other materials provided with the distribution.
 *
 * * Neither the name of the copyright holder nor the names of its
 *   contributors may be used to endorse or promote products derived from
 *   this software without specific prior written permission.
 *
 * THIS SOFTWARE IS PROVIDED BY THE COPYRIGHT HOLDERS AND CONTRIBUTORS "AS IS"
 * AND ANY EXPRESS OR IMPLIED WARRANTIES, INCLUDING, BUT NOT LIMITED TO, THE
 * IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR PURPOSE ARE
 * DISCLAIMED. IN NO EVENT SHALL THE COPYRIGHT HOLDER OR CONTRIBUTORS BE LIABLE
 * FOR ANY DIRECT, INDIRECT, INCIDENTAL, SPECIAL, EXEMPLARY, OR CONSEQUENTIAL
 * DAMAGES (INCLUDING, BUT NOT LIMITED TO, PROCUREMENT OF SUBSTITUTE GOODS OR
 * SERVICES; LOSS OF USE, DATA, OR PROFITS; OR BUSINESS INTERRUPTION) HOWEVER
 * CAUSED AND ON ANY THEORY OF LIABILITY, WHETHER IN CONTRACT, STRICT LIABILITY,
 * OR TORT (INCLUDING NEGLIGENCE OR OTHERWISE) ARISING IN ANY WAY OUT OF THE USE
 * OF THIS SOFTWARE, EVEN IF ADVISED OF THE POSSIBILITY OF SUCH DAMAGE.
 */

declare(strict_types=1);

namespace App\Tests\Unit\Code;

use App\Code\Validator\CodeValidator;
use App\Code\Validator\Error;
use function array_keys;
use function array_map;
use function count;
use Generator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use function range;
use function sprintf;

final class CodeValidatorTest extends TestCase
{
    private CodeValidator $codeValidator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->codeValidator = new CodeValidator();
    }

    /**
     * @param array<int, string> $expectedErrors
     */
    #[DataProvider('provideCodeExamples')]
    public function test_it_validates_php_code(string $phpCode, array $expectedErrors): void
    {
        $errors = $this->codeValidator->validate($phpCode);

        $actualErrorMessages = array_map(
            static function (Error $error): string {
                return $error->getMessage();
            },
            $errors
        );

        self::assertSame($expectedErrors, $actualErrorMessages);
    }

    public function test_it_lists_functions_disabled_on_php_level_without_the_ones_phpunit_needs(): void
    {
        $disabledFunctions = CodeValidator::getListOfDisabledFunctionsOnPhpLevel();

        self::assertSame(range(0, count($disabledFunctions) - 1), array_keys($disabledFunctions));
        self::assertContains('exec', $disabledFunctions);
        self::assertNotContains('getenv', $disabledFunctions);
        self::assertNotContains('fileperms', $disabledFunctions);
    }

    public static function provideCodeExamples(): Generator
    {
        yield 'Valid code with no errors' => [
            <<<'PHP'
<?php

namespace Infected;

class Test
{
    public function add(int $a, int $b) : int
    {
        return $a + $b;
    }
}
PHP,
            [],
        ];

        yield 'Invalid function keyword' => [
            <<<'PHP'
<?php

namespace Xyz;

class Test
{
    public fun test()
    {
    
    }
}
PHP,
            [
                'Syntax error, unexpected T_STRING, expecting T_VARIABLE on line 7',
            ],
        ];

        yield 'Null point exception' => [
            <<<'PHP'
<?php

namespace Xyz;

class Test
{
    public function test()
    {
        $obj%->get();
    }
}
PHP,
            [
                'Syntax error, unexpected T_OBJECT_OPERATOR on line 9',
            ],
        ];

        yield 'Invalid parameters' => [
            <<<'PHP'
<?php

namespace Xyz;

class Test
{
    public function test($a => $b)
    {
        
    }
}
PHP,
            [
                'Syntax error, unexpected T_DOUBLE_ARROW, expecting \')\' on line 7',
            ],
        ];

        yield 'Abstract final class' => [
            <<<'PHP'
<?php

namespace Xyz;

final abstract class Test
{
    public function test()
    {
    }
}
PHP,
            [
                'Cannot use the final modifier on an abstract class on line 5',
            ],
        ];

        yield 'Invalid math operation' => [
            <<<'PHP'
<?php

namespace Xyz;

final class Test
{
    public function test()
    {
        1 +*- 2;
    }
}
PHP,
            [
                'Syntax error, unexpected \'*\' on line 9',
            ],
        ];

        yield 'No closing bracket in function' => [
            <<<'PHP'
<?php

namespace Xyz;

final class Test
{
    public function test()
    {
}
PHP,
            [
                'Syntax error, unexpected EOF on line 9',
            ],
        ];

        yield from self::provideForbiddenFunctionsExamples();
    }

    private static function provideForbiddenFunctionsExamples(): Generator
    {
        foreach (CodeValidator::FORBIDDEN_FUNCTIONS as $function) {
            yield sprintf('Forbidden function "%s"', $function) => [
                <<<"PHP"
<?php

namespace Xyz;

final class Test
{
    public function test()
    {
        $function('');
    }
}
PHP,
                [
                    sprintf('Function "%s" on line 9 is not allowed to be used in Playground.', $function),
                ],
            ];
        }

        yield 'Backticks' => [
            <<<'PHP'
<?php

namespace Xyz;

final class Test
{
    public function test()
    {
        `rm -rf ./folder`;
    }
}
PHP,
            [
                'Using Backticks ("``") is not allowed in Playground.',
            ],
        ];
    }
}
