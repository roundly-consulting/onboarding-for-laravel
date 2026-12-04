<?php

declare(strict_types=1);

use RoundlyConsulting\Onboarding\DataTransferObjects\SectionData;
use RoundlyConsulting\Onboarding\Flow;
use RoundlyConsulting\Onboarding\Step;

/*
 * The contract fixture the Rust twin (onboarding-for-rust-laravel) copies byte-identical: the
 * wire shapes of a fixed scenario (a flow's array form, its sections, a completed and an empty
 * flow, the progress numbers) and the step keys slugged from titles. Run with
 * ONBOARDING_WRITE_CONTRACT=1 to rewrite it.
 */

function onboardingContract(string $name, string $actual): void
{
    $path = __DIR__.'/../Fixtures/contract/'.$name;

    if (getenv('ONBOARDING_WRITE_CONTRACT') === '1') {
        @mkdir(dirname($path), 0777, true);
        file_put_contents($path, $actual);
    }

    expect($actual)->toBe((string) file_get_contents($path), "contract fixture [{$name}]");
}

/** @param array<mixed> $value */
function onboardingContractJson(array $value): string
{
    return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
}

it('matches the wire contract fixture', function (): void {
    $flow = Flow::make('Profile setup')->of([
        Step::make('Upload a photo')
            ->key('photo')
            ->cta('Upload now')
            ->action('/profile/photo')
            ->group('profile')
            ->meta(['icon' => 'camera', 'weight' => 2])
            ->completeIf(fn (): bool => true),
        Step::make('Verify your e-mail')
            ->group('profile')
            ->completeIf(fn (): bool => false),
        Step::make('Add a card')
            ->group('billing')
            ->order(5)
            ->meta(['stripe'])
            ->completeIf(fn (): bool => true),
        Step::make('Take the tour')
            ->optional()
            ->order(7)
            ->completeIf(fn (): bool => false),
        Step::make('Hidden step')
            ->excludeIf(fn (): bool => true),
    ]);

    $completed = Flow::make('Done')->of([
        Step::make('One')->completeIf(fn (): bool => true),
        Step::make('Two')->optional()->completeIf(fn (): bool => false),
    ]);

    $thirds = new Flow([
        Step::make('A')->completeIf(fn (): bool => true),
        Step::make('B')->completeIf(fn (): bool => true),
        Step::make('C')->completeIf(fn (): bool => false),
    ]);

    $titles = [
        'Upload A Photo',
        'Add a bio',
        'Nahrajte profilovú fotku',
        'Účet & nastavenia',
        'Step #1: verify e-mail!',
        'foo@bar_baz',
        '  Spaces   around  ',
        'Straße – Größe',
        '',
    ];

    onboardingContract('wire.json', onboardingContractJson([
        'flow' => $flow->toArray(),
        'sections' => $flow->sections()->map(fn (SectionData $section): array => $section->toArray())->all(),
        'progress' => [
            'count' => $flow->count(),
            'completed_count' => $flow->completedCount(),
            'position' => $flow->position(),
            'current_step_index' => $flow->currentStepIndex(),
            'percentage' => $flow->percentageCompleted(),
            'required_percentage' => $flow->requiredPercentageCompleted(),
            'is_started' => $flow->isStarted(),
            'is_completed' => $flow->isCompleted(),
        ],
        'thirds' => [
            'percentage' => $thirds->percentageCompleted(),
            'required_percentage' => $thirds->requiredPercentageCompleted(),
        ],
        'completed_flow' => $completed->toArray(),
        'empty_flow' => (new Flow)->toArray(),
        'step' => Step::make('My Title')->cta('Complete Profile')->action('complete-profile')->meta(['test' => 'yes'])->toArray(),
        'keys' => array_map(
            static fn (string $title): array => ['title' => $title, 'key' => Step::make($title)->stepKey()],
            $titles,
        ),
    ]));
});
