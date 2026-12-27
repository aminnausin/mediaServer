<?php

namespace App\Http\Controllers\Api\V1\Profile;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProfileResource;
use App\Models\User;
use App\Traits\HasMeaningfulChanges;
use App\Traits\HttpResponses;
use App\Traits\LogsModelChanges;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class ProfileController extends Controller {
    use HasMeaningfulChanges;
    use HttpResponses;
    use LogsModelChanges;

    /**
     * Display the specified resource.
     * Get user by id
     *
     * @return Response
     */
    public function show(int $id) {
        try {
            return new ProfileResource(User::with('profile')->findOrFail(isset($id) ? $id : Auth::id()));
        } catch (ModelNotFoundException $th) {
            return $this->error(null, 'User not found', 404);
        } catch (\Throwable $th) {
            return $this->error(null, 'Unable to get user. Error: ' . $th->getMessage(), 500);
        }
    }

    public function findUser(Request $request) {
        try {
            return new ProfileResource(User::with(['profile', 'profile.primaryAvatar', 'profile.primaryBanner', 'profile.images'])->where('name', $request->username ?? Auth::user()->name)->firstOrFail());
        } catch (ModelNotFoundException $th) {
            return $this->error(null, 'User not found', 404);
        } catch (\Throwable $th) {
            return $this->error(null, 'Unable to get user. Error: ' . $th->getMessage(), 500);
        }
    }

    public function destroy(Request $request): Response {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::guard('web')->logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
