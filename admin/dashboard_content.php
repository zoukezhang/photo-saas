<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon blue">👥</div>
            <div>
                <div class="stat-title">总用户数</div>
                <div class="stat-value"><?php echo $total_users; ?></div>
            </div>
        </div>
        <div class="stat-change">注册用户</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon green">📸</div>
            <div>
                <div class="stat-title">总照片数</div>
                <div class="stat-value"><?php echo $total_photos; ?></div>
            </div>
        </div>
        <div class="stat-change">生成照片</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon orange">🎨</div>
            <div>
                <div class="stat-title">总模板数</div>
                <div class="stat-value"><?php echo $total_templates; ?></div>
            </div>
        </div>
        <div class="stat-change">用户模板</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon purple">👁️</div>
            <div>
                <div class="stat-title">总访问量</div>
                <div class="stat-value"><?php echo $total_visits; ?></div>
            </div>
        </div>
        <div class="stat-change">PV 访问</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon blue">🌍</div>
            <div>
                <div class="stat-title">独立访客</div>
                <div class="stat-value"><?php echo $unique_visitors; ?></div>
            </div>
        </div>
        <div class="stat-change">UV 访客</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon green">🧧</div>
            <div>
                <div class="stat-title">用户红包总数</div>
                <div class="stat-value"><?php echo $total_user_qrs; ?></div>
            </div>
        </div>
        <div class="stat-change">用户红包</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon orange">🎁</div>
            <div>
                <div class="stat-title">已使用红包</div>
                <div class="stat-value"><?php echo $used_user_qrs; ?></div>
            </div>
        </div>
        <div class="stat-change">已分配</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon purple">📦</div>
            <div>
                <div class="stat-title">剩余红包</div>
                <div class="stat-value"><?php echo $remaining_user_qrs; ?></div>
            </div>
        </div>
        <div class="stat-change">未分配</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📊 数据概览</h2>
    </div>
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon blue">🌐</div>
                <div>
                    <div class="stat-title">公开照片</div>
                    <div class="stat-value"><?php echo $public_photos; ?></div>
                </div>
            </div>
            <div class="stat-change">展示中</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon green">🎨</div>
                <div>
                    <div class="stat-title">公开模板</div>
                    <div class="stat-value"><?php echo $public_templates; ?></div>
                </div>
            </div>
            <div class="stat-change">可用模板</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon orange">📊</div>
                <div>
                    <div class="stat-title">平均每用户照片</div>
                    <div class="stat-value"><?php echo $total_users > 0 ? round($total_photos / $total_users, 1) : 0; ?></div>
                </div>
            </div>
            <div class="stat-change">活跃度</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon purple">📈</div>
                <div>
                    <div class="stat-title">红包使用率</div>
                    <div class="stat-value"><?php echo $total_user_qrs > 0 ? round(($used_user_qrs / $total_user_qrs) * 100, 1) . '%' : '0%'; ?></div>
                </div>
            </div>
            <div class="stat-change">使用比例</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">🔥 最近活动</h2>
    </div>
    <table class="table">
        <thead>
            <tr>
                <th>类型</th>
                <th>用户</th>
                <th>时间</th>
                <th>状态</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $recent_photos = $db->query("SELECT p.*, u.name as user_name FROM photos p LEFT JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 5");
            while ($photo = $recent_photos->fetchArray(SQLITE3_ASSOC)):
            ?>
            <tr>
                <td>
                    <?php
                    if ($photo['mode'] === 'chief_photo') {
                        echo '<span class="badge success">合影</span>';
                    } elseif ($photo['mode'] === 'ai_greeting') {
                        echo '<span class="badge warning">拜年图</span>';
                    } else {
                        echo '<span class="badge">其他</span>';
                    }
                    ?>
                </td>
                <td><?php echo htmlspecialchars($photo['user_name'] ?? '匿名'); ?></td>
                <td><?php echo date('Y-m-d H:i', strtotime($photo['created_at'])); ?></td>
                <td>
                    <?php if ($photo['is_public']): ?>
                        <span class="badge success">公开</span>
                    <?php else: ?>
                        <span class="badge warning">私密</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
