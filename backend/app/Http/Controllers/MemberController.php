<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    /**
     * Display a listing of members.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Member::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $term = $request->string('search')->trim();

                $query->where(function ($subQuery) use ($term) {
                    $subQuery->where('name', 'like', "%{$term}%")
                        ->orWhere('national_id', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('unit'), fn($query) => $query->where('unit', $request->string('unit')))
            ->when($request->filled('status'), fn($query) => $query->where('status', $request->string('status')))
            ->when(
                $request->filled('membership_type'),
                fn($query) => $query->where('membership_type', $request->string('membership_type'))
            )
            ->orderByDesc('id');

        $members = $query->get();

        return response()->json([
            'data' => $members,
            'total' => $members->count(),
        ]);
    }

    /**
     * Store a newly created member.
     */
    public function store(StoreMemberRequest $request): JsonResponse
    {
        $data = $request->validated();

        $member = Member::create($data);

        return response()->json($member, 201);
    }

    /**
     * Display the specified member.
     */
    public function show(Member $member): JsonResponse
    {
        return response()->json($member);
    }

    /**
     * Update the specified member.
     */
    public function update(UpdateMemberRequest $request, Member $member): JsonResponse
    {
        $data = $request->validated();

        $member->update($data);

        return response()->json($member);
    }

    /**
     * Remove the specified member.
     */
    public function destroy(Member $member): JsonResponse
    {
        $member->delete();

        return response()->json(null, 204);
    }
}
