<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户仪表板 - OAuth2 客户端</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 50px;
            max-width: 700px;
            width: 100%;
        }

        h1 {
            color: #333;
            font-size: 2.2em;
            margin-bottom: 10px;
            font-weight: 700;
            text-align: center;
        }

        .subtitle {
            color: #666;
            text-align: center;
            margin-bottom: 40px;
            font-size: 1.1em;
        }

        .user-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }

        .user-icon {
            font-size: 3em;
            text-align: center;
            margin-bottom: 20px;
        }

        .user-info {
            font-size: 1.1em;
            line-height: 2;
        }

        .user-info strong {
            display: inline-block;
            width: 150px;
            font-weight: 600;
        }

        .info-row {
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .token-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .token-section h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.2em;
        }

        .token-info {
            font-size: 0.95em;
            line-height: 1.8;
            color: #666;
        }

        .token-info p {
            margin-bottom: 10px;
        }

        .token-info code {
            background: #e9ecef;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
            color: #e83e8c;
            font-size: 0.9em;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 15px 40px;
            font-size: 1.1em;
            border-radius: 50px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: all 0.3s ease;
            box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
            font-weight: 600;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 12px 30px rgba(102, 126, 234, 0.5);
        }

        .btn-secondary {
            background: #6c757d;
            box-shadow: 0 8px 20px rgba(108, 117, 125, 0.3);
        }

        .btn-secondary:hover {
            box-shadow: 0 12px 30px rgba(108, 117, 125, 0.4);
        }

        .btn-container {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
        }

        .success-badge {
            background: #28a745;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.9em;
            display: inline-block;
            margin-left: 10px;
        }

        @media (max-width: 600px) {
            .btn-container {
                flex-direction: column;
            }
            
            .user-info strong {
                width: 100px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🎉 登录成功</h1>
        <p class="subtitle">欢迎回来！</p>

        <div class="user-card">
            <div class="user-icon">👤</div>
            <div class="user-info">
                <div class="info-row">
                    <strong>用户 ID:</strong> {{ $user->oauthAccount->provider_user_id ?? $user->id }}
                </div>
                <div class="info-row">
                    <strong>姓名:</strong> {{ $user->name }}
                </div>
                <div class="info-row">
                    <strong>邮箱:</strong> {{ $user->email }}
                    @if($user->email_verified_at)
                        <span class="success-badge">✓ 已验证</span>
                    @endif
                </div>
                <div class="info-row">
                    <strong>最后更新:</strong> {{ $user->updated_at->format('Y-m-d H:i:s') }}
                </div>
            </div>
        </div>

        <div class="token-section">
            <h3>🔐 会话信息</h3>
            <div class="token-info">
                <p><strong>认证方式:</strong> OAuth 2.0 授权码模式</p>
                <p><strong>令牌类型:</strong> <code>Bearer Token</code></p>
                <p><strong>授权服务器:</strong> <code>{{ config('services.oauth.server_url') }}</code></p>
                @if(session('expires_in'))
                <p><strong>令牌有效期:</strong> {{ round(session('expires_in') / 86400) }} 天</p>
                @endif
                <p><strong>数据来源:</strong> OIDC UserInfo 端点 (<code>/oauth/userinfo</code>)</p>
            </div>
        </div>

        <div class="btn-container">
            <a href="{{ url('/refresh') }}" class="btn btn-secondary">刷新令牌</a>
            <a href="{{ url('/logout') }}" class="btn">退出登录</a>
        </div>
    </div>
</body>
</html>
