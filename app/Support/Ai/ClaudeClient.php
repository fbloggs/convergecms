<?php

namespace App\Support\Ai;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\PermissionDeniedException;
use Anthropic\Core\Exceptions\RateLimitException;

/**
 * The one place the CMS calls the Claude API. Asks for JSON that matches a schema
 * (structured outputs) and returns it decoded. Swapped for a fake in tests.
 */
class ClaudeClient
{
    public function configured(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    /**
     * @param  array<string, mixed>  $schema  JSON schema for the reply
     * @return array<string, mixed>
     *
     * @throws AiException when the reply can't be used
     */
    public function json(string $system, string $prompt, array $schema, int $maxTokens = 16000): array
    {
        if (! $this->configured()) {
            throw new AiException('AI drafting is not set up: ANTHROPIC_API_KEY is missing from .env.');
        }

        $client = new Client(apiKey: config('services.anthropic.key'));

        try {
            $message = $client->beta->messages->create(
                model: config('services.anthropic.model'),
                maxTokens: $maxTokens,
                system: $system,
                messages: [['role' => 'user', 'content' => $prompt]],
                outputConfig: [
                    'effort' => 'medium',
                    'format' => ['type' => 'json_schema', 'schema' => $schema],
                ],
                // If a safety check declines the request, let the API retry it on another model.
                betas: ['server-side-fallback-2026-07-01'],
                fallbacks: 'default',
            );
        } catch (AuthenticationException|PermissionDeniedException $e) {
            report($e);

            throw new AiException('The Claude API key was refused. Check ANTHROPIC_API_KEY in .env.', previous: $e);
        } catch (RateLimitException $e) {
            throw new AiException('The Claude usage limit was reached. Please try again later.', previous: $e);
        } catch (APIStatusException|APIConnectionException $e) {
            report($e);

            throw new AiException('Claude could not be reached. Please try again in a minute.', previous: $e);
        }

        logger()->info('Claude request', [
            'model' => $message->model,
            'input_tokens' => $message->usage->inputTokens,
            'output_tokens' => $message->usage->outputTokens,
            'user_id' => auth()->id(),
        ]);

        if ($message->stopReason === 'refusal') {
            throw new AiException('Claude declined this request. Try describing the page differently.');
        }

        if ($message->stopReason === 'max_tokens') {
            throw new AiException('The page was too long to finish. Try asking for fewer sections.');
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $data = json_decode($block->text, true);

                if (is_array($data)) {
                    return $data;
                }
            }
        }

        throw new AiException('Claude returned an unexpected reply. Please try again.');
    }
}
