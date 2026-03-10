<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Traits\ResolvesCondominium;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Unit;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;

class PollController extends Controller
{
    use ResolvesCondominium;
    /**
     * List active + scheduled polls.
     */
    public function index(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $polls = Poll::forCondominium($condominiumId)
            ->whereIn('status', ['activa', 'programada'])
            ->with(['options.votes', 'votes'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($p) => $this->formatPoll($p));

        return response()->json([
            'message' => 'Polls retrieved successfully',
            'data'    => $polls,
        ]);
    }

    /**
     * List closed (historic) polls.
     */
    public function history(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $polls = Poll::forCondominium($condominiumId)
            ->closed()
            ->with(['options.votes', 'votes'])
            ->orderByDesc('end_date')
            ->get()
            ->map(fn($p) => $this->formatPoll($p));

        return response()->json([
            'message' => 'Historic polls retrieved successfully',
            'data'    => $polls,
        ]);
    }

    /**
     * Show poll detail with voters.
     */
    public function show(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);

        $poll = Poll::forCondominium($condominiumId)
            ->with(['options.votes.user', 'options.votes.unit', 'votes'])
            ->find($id);

        if (!$poll) {
            return response()->json(['message' => 'Poll not found'], 404);
        }

        return response()->json([
            'message' => 'Poll retrieved successfully',
            'data'    => $this->formatPollDetail($poll),
        ]);
    }

    /**
     * Create a new poll with options.
     */
    public function store(Request $request)
    {
        $condominiumId = $this->getCondominiumId($request);

        if (!$condominiumId) {
            return response()->json(['message' => 'No condominium context found'], 400);
        }

        $validated = $request->validate([
            'title'                    => ['required', 'string', 'max:255'],
            'description'              => ['nullable', 'string', 'max:1000'],
            'end_date'                 => ['required', 'date', 'after:today'],
            'is_anonymous'             => ['nullable', 'boolean'],
            'allow_multiple_selection' => ['nullable', 'boolean'],
            'options'                  => ['required', 'array', 'min:2'],
            'options.*'                => ['required', 'string', 'max:255'],
        ]);

        $poll = Poll::create([
            'condominium_id'           => $condominiumId,
            'user_id'                  => $request->user()->id,
            'title'                    => $validated['title'],
            'description'              => $validated['description'] ?? null,
            'status'                   => 'activa',
            'end_date'                 => $validated['end_date'],
            'is_anonymous'             => $validated['is_anonymous'] ?? true,
            'allow_multiple_selection' => $validated['allow_multiple_selection'] ?? false,
        ]);

        foreach ($validated['options'] as $optionText) {
            PollOption::create([
                'poll_id' => $poll->id,
                'text'    => $optionText,
            ]);
        }

        $poll->load(['options', 'votes']);

        // Push notification: new poll
        try {
            $pushService = new PushNotificationService();
            $pushService->sendToCondominium(
                $condominiumId,
                '🗳️ Nueva encuesta',
                $poll->title,
                ['type' => 'poll']
            );
        } catch (\Exception $e) {}

        return response()->json([
            'message' => 'Poll created successfully',
            'data'    => $this->formatPoll($poll),
        ], 201);
    }

    /**
     * Close a poll.
     */
    public function close(Request $request, $id)
    {
        $condominiumId = $this->getCondominiumId($request);
        $poll = Poll::forCondominium($condominiumId)
            ->active()
            ->find($id);

        if (!$poll) {
            return response()->json(['message' => 'Poll not found or already closed'], 404);
        }

        $poll->update(['status' => 'cerrada']);
        $poll->load(['options.votes', 'votes']);

        return response()->json([
            'message' => 'Poll closed successfully',
            'data'    => $this->formatPoll($poll->fresh(['options.votes', 'votes'])),
        ]);
    }

    // ── Helpers ─────────────────────────────────────────

    private function formatPoll(Poll $poll): array
    {
        $totalVotes = $poll->votes->count();
        $totalUnits = Unit::where('condominium_id', $poll->condominium_id)->count();

        return [
            'total_units'              => $totalUnits,
            'id'                       => $poll->id,
            'title'                    => $poll->title,
            'description'              => $poll->description,
            'status'                   => $poll->status,
            'end_date'                 => $poll->end_date->toIso8601String(),
            'is_anonymous'             => $poll->is_anonymous,
            'allow_multiple_selection' => $poll->allow_multiple_selection,
            'total_votes'              => $totalVotes,
            'options'                  => $poll->options->map(function ($opt) use ($totalVotes) {
                $optVotes = $opt->votes->count();
                return [
                    'id'         => $opt->id,
                    'text'       => $opt->text,
                    'votes'      => $optVotes,
                    'percentage' => $totalVotes > 0
                        ? round(($optVotes / $totalVotes) * 100, 1)
                        : 0,
                ];
            }),
            'created_at' => $poll->created_at?->toIso8601String(),
        ];
    }

    private function formatPollDetail(Poll $poll): array
    {
        $totalVotes = $poll->votes->count();
        $totalUnits = Unit::where('condominium_id', $poll->condominium_id)->count();

        return [
            'total_units'              => $totalUnits,
            'id'                       => $poll->id,
            'title'                    => $poll->title,
            'description'              => $poll->description,
            'status'                   => $poll->status,
            'end_date'                 => $poll->end_date->toIso8601String(),
            'is_anonymous'             => $poll->is_anonymous,
            'allow_multiple_selection' => $poll->allow_multiple_selection,
            'total_votes'              => $totalVotes,
            'options'                  => $poll->options->map(function ($opt) use ($totalVotes, $poll) {
                $optVotes = $opt->votes->count();
                $voters = [];

                if (!$poll->is_anonymous) {
                    $voters = $opt->votes->map(function ($vote) {
                        return [
                            'id'       => $vote->user_id,
                            'name'     => $vote->user?->name ?? 'Unknown',
                            'unit'     => $vote->unit?->name ?? '',
                            'voted_at' => $vote->created_at?->toIso8601String(),
                        ];
                    });
                }

                return [
                    'id'         => $opt->id,
                    'text'       => $opt->text,
                    'votes'      => $optVotes,
                    'percentage' => $totalVotes > 0
                        ? round(($optVotes / $totalVotes) * 100, 1)
                        : 0,
                    'voters'     => $voters,
                ];
            }),
            'created_at' => $poll->created_at?->toIso8601String(),
        ];
    }
}
