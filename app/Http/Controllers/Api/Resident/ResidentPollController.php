<?php

namespace App\Http\Controllers\Api\Resident;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Models\PollVote;
use App\Models\Unit;
use Illuminate\Http\Request;

class ResidentPollController extends Controller
{
    /**
     * List active polls for the resident's condominium.
     * Includes whether the current user has already voted.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $profile = $user->profiles()->where('role', 'resident')->first();

        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $polls = Poll::forCondominium($profile->condominium_id)
            ->active()
            ->with(['options.votes', 'votes'])
            ->orderByDesc('created_at')
            ->get()
            ->map(fn($p) => $this->formatPoll($p, $user->id));

        return response()->json([
            'message' => 'Polls retrieved successfully',
            'data' => $polls,
        ]);
    }

    /**
     * Submit a vote for a poll option.
     */


    public function vote(Request $request, $pollId)
    {
        $user = $request->user();
        $profile = $user->profiles()->where('role', 'resident')->first();

        if (!$profile) {
            return response()->json([
                'message' => 'No resident profile found'
            ], 403);
        }

        $poll = Poll::forCondominium($profile->condominium_id)
            ->active()
            ->find($pollId);

        if (!$poll) {
            return response()->json([
                'message' => 'Poll not found or closed'
            ], 404);
        }

        // No permitir ambas llaves al mismo tiempo
        if ($request->filled('option_id') && $request->filled('option_ids')) {
            return response()->json([
                'message' => 'Debes enviar option_id o option_ids, pero no ambos.'
            ], 422);
        }

        $validated = $request->validate([
            'option_id' => ['nullable', 'integer', 'exists:poll_options,id', 'required_without:option_ids'],
            'option_ids' => ['nullable', 'array', 'min:1', 'required_without:option_id'],
            'option_ids.*' => ['integer', 'exists:poll_options,id'],
        ]);

        // Normalizar todo a un arreglo
        $optionIds = [];

        if (!empty($validated['option_id'])) {
            $optionIds = [(int) $validated['option_id']];
        }

        if (!empty($validated['option_ids'])) {
            $optionIds = array_map('intval', $validated['option_ids']);
        }

        // Evitar duplicados en voto múltiple
        if (count($optionIds) !== count(array_unique($optionIds))) {
            return response()->json([
                'message' => 'No se permiten opciones duplicadas.'
            ], 422);
        }

        // Check if user already voted on this poll
        $existingVote = PollVote::where('poll_id', $poll->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existingVote) {
            return response()->json([
                'message' => 'Ya has votado en esta encuesta'
            ], 422);
        }

        // Verificar que todas las opciones pertenezcan a esta encuesta
        $validOptionIds = $poll->options()
            ->whereIn('id', $optionIds)
            ->pluck('id')
            ->map(fn($id) => (int) $id)
            ->toArray();

        sort($validOptionIds);
        $sentOptionIds = $optionIds;
        sort($sentOptionIds);

        if ($validOptionIds !== $sentOptionIds) {
            return response()->json([
                'message' => 'Una o más opciones no pertenecen a esta encuesta'
            ], 422);
        }

        // Guardar uno o varios votos
        foreach ($optionIds as $optionId) {
            PollVote::create([
                'poll_id' => $poll->id,
                'poll_option_id' => $optionId,
                'user_id' => $user->id,
                'unit_id' => $profile->unit_id,
            ]);
        }

        // Reload and return updated poll
        $poll->load(['options.votes', 'votes']);

        return response()->json([
            'message' => 'Voto registrado correctamente',
            'data' => $this->formatPoll($poll, $user->id),
        ], 200);
    }
    /*
    public function vote(Request $request, $pollId)
    {
        $user = $request->user();
        $profile = $user->profiles()->where('role', 'resident')->first();

        if (!$profile) {
            return response()->json(['message' => 'No resident profile found'], 403);
        }

        $poll = Poll::forCondominium($profile->condominium_id)
            ->active()
            ->find($pollId);

        if (!$poll) {
            return response()->json(['message' => 'Poll not found or closed'], 404);
        }

        $validated = $request->validate([
            'option_id' => 'required|exists:poll_options,id',
        ]);

        // Check if user already voted on this poll
        $existingVote = PollVote::where('poll_id', $poll->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existingVote) {
            return response()->json(['message' => 'Ya has votado en esta encuesta'], 422);
        }

        // Verify the option belongs to this poll
        $option = $poll->options()->find($validated['option_id']);
        if (!$option) {
            return response()->json(['message' => 'Option not found in this poll'], 422);
        }

        PollVote::create([
            'poll_id'        => $poll->id,
            'poll_option_id' => $validated['option_id'],
            'user_id'        => $user->id,
            'unit_id'        => $profile->unit_id,
        ]);

        // Reload and return updated poll
        $poll->load(['options.votes', 'votes']);

        return response()->json([
            'message' => 'Voto registrado correctamente',
            'data'    => $this->formatPoll($poll, $user->id),
        ]);
    }
*/
    // ── Helpers ─────────────────────────────────────────

    private function formatPoll(Poll $poll, int $userId): array
    {
        $totalVotes = $poll->votes->count();
        $userVote = $poll->votes->where('user_id', $userId)->first();

        return [
            'id' => $poll->id,
            'title' => $poll->title,
            'description' => $poll->description,
            'status' => $poll->status,
            'end_date' => $poll->end_date->toIso8601String(),
            'is_anonymous' => $poll->is_anonymous,
            'allow_multiple_selection' => $poll->allow_multiple_selection,
            'total_votes' => $totalVotes,
            'has_voted' => $userVote !== null,
            'voted_option_id' => $userVote?->poll_option_id,
            'options' => $poll->options->map(function ($opt) use ($totalVotes) {
                $optVotes = $opt->votes->count();
                return [
                    'id' => $opt->id,
                    'text' => $opt->text,
                    'votes' => $optVotes,
                    'percentage' => $totalVotes > 0
                        ? round(($optVotes / $totalVotes) * 100, 1)
                        : 0,
                ];
            }),
            'created_at' => $poll->created_at?->toIso8601String(),
        ];
    }
}
