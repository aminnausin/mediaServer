<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Traits\HttpResponses;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UserController extends Controller {
    use HttpResponses;

    /**
     * Display a listing of users, restricted by access permissions.
     */
    public function index() {
        $query = User::with('avatar', 'profile');

        if (! config('access.users.index') && Auth::id() !== 1 && ! (app()->environment('demo') && Auth::user()?->email === config('demo.auth_email'))) {
            $query->where('id', Auth::id());
        }

        return UserResource::collection($query->orderBy('name')->get());
    }

    /**
     * Delete the specified user.
     */
    public function destroy(User $user) {
        if (Auth::id() !== 1 || Auth::id() === $user->id || (app()->environment('demo') && $user->email === config('demo.auth_email'))) {
            return $this->forbidden();
        }

        return $user->delete() ? $this->success('', 'Success', 200) : $this->error('', 'Not found', 404);
    }

    public function sessionCount() {
        // Try returning plausible data if api response is successful
        try {
            $token = config('services.plausible.token');
            $siteId = config('services.plausible.site_id');
            $plausibleDomain = config('services.plausible.domain');

            if ($token && $siteId && $plausibleDomain) {
                $response = app('plausible.client')->get('/api/v1/stats/realtime/visitors', [
                    'headers' => [
                        'Authorization' => 'Bearer ' . $token,
                    ],
                    'query' => [
                        'site_id' => $siteId,
                    ],
                ]);

                if ($response->getStatusCode() >= 200 && $response->getStatusCode() < 300) {
                    return json_decode($response->getBody(), true);
                }

                Log::warning('Plausible API responded with non-success status: ' . $response->getBody());
            }
        } catch (\Throwable $th) {
            Log::warning('Plausible Internal Error: ' . $th->getMessage());
        }

        // Default to returning internal session count and only throw this error
        try {
            return
                DB::table('sessions')
                    ->whereNotNull('user_id')
                    ->distinct()
                    ->count('user_id');
        } catch (\Throwable $th) {
            return $this->error(0, 'Unable to get count of logged in users. Error: ' . $th->getMessage(), 500);
        }
    }
}
