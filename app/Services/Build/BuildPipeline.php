<?php

namespace App\Services\Build;

use App\Models\Site;
use App\Services\Ai\AiUnavailableException;
use App\Services\Ingest\SourceIngestor;

/**
 * Resumable state machine:  new -> ingested -> searched -> extracted -> generated
 *
 * Each call advances as far as it can. It pauses (status=needs_input) whenever the
 * owner must answer a question, and stops (status=ai_failed) if the AI is down —
 * nothing is lost, and "Retry" resumes from the same stage.
 */
class BuildPipeline
{
    public function __construct(
        private SourceIngestor $ingestor,
        private WebSearcher $searcher,
        private FactExtractor $extractor,
        private FactResolver $resolver,
        private SiteGenerator $generator,
    ) {
    }

    public function run(Site $site): Site
    {
        @set_time_limit(300);

        try {
            if ($site->stage === 'new') {
                $this->ingestor->readPending($site);
                $site->update(['stage' => 'ingested']);
            }

            if ($site->stage === 'ingested') {
                $this->searcher->run($site);
                $site->update(['stage' => 'searched']);
                if ($this->paused($site)) {
                    return $site;
                }
            }

            if ($site->stage === 'searched') {
                if ($this->paused($site)) {
                    return $site;
                }
                $this->extractor->run($site);
                $this->resolver->buildQuestions($site);
                $site->update(['stage' => 'extracted']);
                if ($this->paused($site)) {
                    return $site;
                }
            }

            if ($site->stage === 'extracted') {
                if ($this->paused($site)) {
                    return $site;
                }
                $this->resolver->resolve($site);
                $this->generator->generate($site);
                $site->update(['stage' => 'generated', 'status' => 'generated', 'last_error' => null, 'built_without_ai' => false]);
            }
        } catch (AiUnavailableException $e) {
            $site->update(['status' => 'ai_failed', 'last_error' => $e->getMessage()]);
        }

        return $site->refresh();
    }

    /** Re-read sources and start over (keeps the owner's inputs, drops AI results). */
    public function restart(Site $site): Site
    {
        $site->clarifications()->delete();
        $site->sources()->where('type', 'search')->delete();
        $site->sources()->where('type', '!=', 'search')->update(['status' => 'pending', 'injection_flags' => null, 'error' => null]);
        $site->update(['stage' => 'new', 'status' => 'draft', 'raw_facts' => null, 'facts' => null]);

        return $this->run($site);
    }

    private function paused(Site $site): bool
    {
        if ($site->openQuestions()->exists()) {
            $site->update(['status' => 'needs_input', 'last_error' => null]);

            return true;
        }

        return false;
    }
}
