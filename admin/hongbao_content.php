<div class="card">
    <div class="card-header">
        <h2 class="card-title">📊 用户红包统计</h2>
    </div>
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon blue">🧧</div>
                <div>
                    <div class="stat-title">用户红包总数</div>
                    <div class="stat-value"><?php echo $total_user_qrs; ?></div>
                </div>
            </div>
            <div class="stat-change">用户红包</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon green">🎁</div>
                <div>
                    <div class="stat-title">用户红包已使用</div>
                    <div class="stat-value"><?php echo $used_user_qrs; ?></div>
                </div>
            </div>
            <div class="stat-change">已分配</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon orange">📦</div>
                <div>
                    <div class="stat-title">用户红包剩余</div>
                    <div class="stat-value"><?php echo $remaining_user_qrs; ?></div>
                </div>
            </div>
            <div class="stat-change">未分配</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon purple">📈</div>
                <div>
                    <div class="stat-title">使用率</div>
                    <div class="stat-value"><?php echo $total_user_qrs > 0 ? round(($used_user_qrs / $total_user_qrs) * 100, 1) . '%' : '0%'; ?></div>
                </div>
            </div>
            <div class="stat-change">使用比例</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📋 用户红包列表</h2>
    </div>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>预览</th>
                <th>所属用户</th>
                <th>状态</th>
                <th>关联模板</th>
                <th>关联照片</th>
                <th>上传时间</th>
                <th>使用时间</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $user_qrs_result = $db->query("SELECT ur.*, u.name as user_name, t.title as template_title FROM user_red_packets ur LEFT JOIN users u ON ur.user_id = u.id LEFT JOIN photo_templates t ON ur.template_id = t.id ORDER BY ur.id DESC LIMIT 50");
            $has_user_qrs = false;
            while ($user_qr = $user_qrs_result->fetchArray(SQLITE3_ASSOC)):
                $has_user_qrs = true;
            ?>
            <tr>
                <td><?php echo $user_qr['id']; ?></td>
                <td>
                    <?php if (!empty($user_qr['qrcode_path'])): ?>
                        <img src="<?php echo htmlspecialchars($user_qr['qrcode_path']); ?>" alt="红包二维码" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2260%22 height=%2260%22%3E%3Crect fill=%22%23f7fafc%22 width=%2260%22 height=%2260%22/%3E%3Ctext fill=%22%23a0aec0%22 font-size=%2212%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3E暂无图片%3C/text%3E%3C/svg%3E';">
                    <?php else: ?>
                        <div style="width: 60px; height: 60px; background: #f7fafc; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #a0aec0; font-size: 12px;">暂无图片</div>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($user_qr['user_name'] ?? 'N/A'); ?></td>
                <td>
                    <?php if ($user_qr['is_used']): ?>
                        <span class="badge danger">已使用</span>
                    <?php else: ?>
                        <span class="badge success">可用</span>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($user_qr['template_title'] ?? 'N/A'); ?></td>
                <td><?php echo $user_qr['photo_id'] ? '#' . $user_qr['photo_id'] : 'N/A'; ?></td>
                <td><?php echo $user_qr['created_at'] ? date('Y-m-d H:i', strtotime($user_qr['created_at'])) : 'N/A'; ?></td>
                <td><?php echo $user_qr['used_at'] ? date('Y-m-d H:i', strtotime($user_qr['used_at'])) : 'N/A'; ?></td>
            </tr>
            <?php endwhile; ?>
            
            <?php if (!$has_user_qrs): ?>
                <tr>
                    <td colspan="8">
                        <div class="empty-state">
                            <div class="empty-state-icon">🧧</div>
                            <div class="empty-state-text">暂无用户红包数据</div>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
