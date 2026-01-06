<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;

class OAuthController extends Controller
{
    private string $serverUrl;
    private string $clientId;
    private string $clientSecret;
    private string $redirectUri;

    public function __construct()
    {
        $this->serverUrl = config('services.oauth.server_url');
        $this->clientId = config('services.oauth.client_id');
        $this->clientSecret = config('services.oauth.client_secret');
        $this->redirectUri = config('services.oauth.redirect_uri');
    }

    /**
     * 跳转到 OAuth 服务器的授权页面
     */
    public function redirectToProvider(Request $request)
    {
        $state = bin2hex(random_bytes(16));
        
        Log::info('OAuth login initiated', [
            'state' => $state,
            'session_id' => session()->getId()
        ]);

        $query = http_build_query([
            'client_id' => $this->clientId,
            'redirect_uri' => $this->redirectUri,
            'response_type' => 'code',
            'scope' => '*',
            'state' => $state,
        ]);

        // 使用 cookie 存储 state，设置为 10 分钟过期
        return redirect($this->serverUrl . '/oauth/authorize?' . $query)
            ->cookie('oauth_state', $state, 10, '/', null, false, true);
    }

    /**
     * 处理 OAuth 服务器的回调
     */
    public function handleCallback(Request $request)
    {
        Log::info('OAuth callback received', [
            'request_state' => $request->get('state'),
            'session_id' => session()->getId(),
            'has_code' => $request->has('code')
        ]);
        
        // 从 cookie 中获取 state
        $state = $request->cookie('oauth_state');
        
        Log::info('State validation', [
            'cookie_state' => $state,
            'request_state' => $request->get('state'),
            'match' => $state === $request->get('state')
        ]);
        
        if (!$state || $state !== $request->get('state')) {
            return redirect('/')->with('error', 'Invalid state parameter. Please try again.');
        }
        if (!$request->has('code')) {
            return redirect('/')->with('error', 'Authorization code not found');
        }

        try {
            // 使用授权码换取访问令牌
            $client = new Client();
            $response = $client->post($this->serverUrl . '/oauth/token', [
                'form_params' => [
                    'grant_type' => 'authorization_code',
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'redirect_uri' => $this->redirectUri,
                    'code' => $request->get('code'),
                ],
            ]);

            $tokenData = json_decode($response->getBody(), true);

            // 保存令牌到 session
            session([
                'access_token' => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'] ?? null,
                'expires_in' => $tokenData['expires_in'] ?? 0,
                'token_created_at' => time(),
            ]);

            Log::info('Token obtained successfully', [
                'has_access_token' => !empty($tokenData['access_token']),
                'has_refresh_token' => !empty($tokenData['refresh_token'])
            ]);

            // 清除 state cookie 并获取用户信息
            return redirect('/dashboard')->cookie('oauth_state', '', -1);

        } catch (GuzzleException $e) {
            Log::error('OAuth token exchange failed: ' . $e->getMessage());
            return redirect('/')->with('error', 'Failed to obtain access token');
        }
    }

    /**
     * 获取用户信息
     */
    public function getUserInfo()
    {
        $accessToken = session('access_token');

        if (!$accessToken) {
            return redirect('/')->with('error', 'Not authenticated');
        }

        try {
            $client = new Client();
            $response = $client->get($this->serverUrl . '/oauth/userinfo', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Accept' => 'application/json',
                ],
            ]);

            $userInfo = json_decode($response->getBody(), true);
            
            return view('dashboard', ['user' => $userInfo]);

        } catch (GuzzleException $e) {
            Log::error('Failed to get user info: ' . $e->getMessage());
            
            // 如果 token 过期，尝试刷新
            if ($e->getCode() === 401 && session('refresh_token')) {
                return $this->refreshToken();
            }
            
            return redirect('/')->with('error', 'Failed to get user information');
        }
    }

    /**
     * 刷新访问令牌
     */
    public function refreshToken()
    {
        $refreshToken = session('refresh_token');

        if (!$refreshToken) {
            return redirect('/')->with('error', 'No refresh token available');
        }

        try {
            $client = new Client();
            $response = $client->post($this->serverUrl . '/oauth/token', [
                'form_params' => [
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $refreshToken,
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                    'scope' => '',
                ],
            ]);

            $tokenData = json_decode($response->getBody(), true);

            // 更新 session 中的令牌
            session([
                'access_token' => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'] ?? $refreshToken,
                'expires_in' => $tokenData['expires_in'] ?? 0,
                'token_created_at' => time(),
            ]);

            return redirect('/dashboard');

        } catch (GuzzleException $e) {
            Log::error('Token refresh failed: ' . $e->getMessage());
            return redirect('/')->with('error', 'Failed to refresh token');
        }
    }

    /**
     * 退出登录
     */
    public function logout()
    {
        session()->forget(['access_token', 'refresh_token', 'expires_in', 'token_created_at']);
        return redirect('/')->with('success', 'Logged out successfully');
    }
}
