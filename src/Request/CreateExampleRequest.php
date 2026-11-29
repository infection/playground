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

namespace App\Request;

use App\Entity\Example;
use App\Infection\Build\InfectionCommit;
use App\Infection\Runner;
use App\Infection\StaticAnalysisTool;
use App\Validator as AppAssert;
use Symfony\Component\Validator\Constraints as Assert;

// the link of the commit of Infection asks GitHub, which limits the requests: only when the rest is valid
#[Assert\GroupSequence(['CreateExampleRequest', self::INFECTION_COMMIT_GROUP])]
class CreateExampleRequest
{
    /**
     * Longer code produces too many mutants to run them in a reasonable time.
     */
    public const MAX_CODE_LENGTH = 10_000;

    public const MAX_CONFIG_LENGTH = 5_000;
    private const string INFECTION_COMMIT_GROUP = 'InfectionCommit';

    /** @var string|null */
    #[AppAssert\ValidPhpCode]
    #[Assert\NotBlank]
    #[Assert\Length(max: self::MAX_CODE_LENGTH)]
    public $code;

    #[AppAssert\ValidPhpCode]
    #[Assert\NotBlank]
    #[Assert\Length(max: self::MAX_CODE_LENGTH)]
    public string $test = '';

    #[AppAssert\JsonSchema(schemaFile: 'infection-config-schema.json')]
    #[Assert\NotBlank]
    #[Assert\Length(max: self::MAX_CONFIG_LENGTH)]
    public string $config = '';

    #[Assert\NotBlank]
    public ?string $infectionVersion = Runner::CURRENT_INFECTION_VERSION;

    #[Assert\NotBlank]
    public ?string $phpunitVersion = Runner::CURRENT_PHPUNIT_VERSION;

    #[Assert\NotBlank]
    public ?string $phpVersion = Runner::CURRENT_PHP_VERSION;

    public ?StaticAnalysisTool $staticAnalysisTool = null;

    // the version a shown run used, NULL for a new run
    public ?string $staticAnalysisToolVersion = null;

    // the link to a pull request or a commit of Infection to build Infection from, NULL for the released version
    #[Assert\Length(max: 200)]
    #[AppAssert\ValidInfectionCommitLink(groups: [self::INFECTION_COMMIT_GROUP])]
    public ?string $infectionCommitUrl = null;

    // the commit of Infection of a shown run, or of a new run once its link is valid, NULL for a released version
    public ?InfectionCommit $infectionCommit = null;

    public static function fromEntity(Example $example): self
    {
        $self = new self();

        $self->code = $example->getCode();
        $self->test = $example->getTest();
        $self->config = $example->getConfig();
        $self->infectionVersion = $example->getInfectionVersion();
        $self->phpunitVersion = $example->getPhpunitVersion();
        $self->phpVersion = $example->getPhpVersion();
        $self->staticAnalysisTool = $example->getStaticAnalysisTool();
        $self->staticAnalysisToolVersion = $example->getStaticAnalysisToolVersion();
        $self->infectionCommit = $example->getInfectionCommit();
        // a new run of the shown one uses the same commit
        $self->infectionCommitUrl = $self->infectionCommit?->getUrl();

        return $self;
    }
}
