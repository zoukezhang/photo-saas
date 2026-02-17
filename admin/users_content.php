<div class="card">
    <div class="card-header">
        <h2 class="card-title">👥 用户列表</h2>
    </div>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>用户名</th>
                <th>邮箱</th>
                <th>设备ID</th>
                <th>IP地址</th>
                <th>注册时间</th>
                <th>状态</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $users_result = $db->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 50");
            $has_users = false;
            while ($user = $users_result->fetchArray(SQLITE3_ASSOC)):
                $has_users = true;
            ?>
            <tr>
                <td><?php echo $user['id']; ?></td>
                <td><?php echo htmlspecialchars($user['name'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($user['email'] ?? 'N/A'); ?></td>
                <td><code><?php echo htmlspecialchars(substr($user['device_id'] ?? 'N/A', 0, 20)); ?></code></td>
                <td><code><?php echo htmlspecialchars($user['ip_address'] ?? 'N/A'); ?></code></td>
                <td><?php echo date('Y-m-d H:i', strtotime($user['created_at'])); ?></td>
                <td>
                    <?php if (empty($user['is_active']) || $user['is_active'] == 0): ?>
                        <span class="badge danger">已封禁</span>
                    <?php else: ?>
                        <span class="badge success">正常</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (empty($user['is_active']) || $user['is_active'] == 0): ?>
                        <form action="dashboard.php?page=users" method="post" style="display: inline;">
                            <input type="hidden" name="action" value="unban_user">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('确定要解封此用户吗？');">解封</button>
                        </form>
                    <?php else: ?>
                        <form action="dashboard.php?page=users" method="post" style="display: inline;">
                            <input type="hidden" name="action" value="ban_user">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('确定要封禁此用户吗？');">封禁</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
            
            <?php if (!$has_users): ?>
                <tr>
                    <td colspan="8">
                        <div class="empty-state">
                            <div class="empty-state-icon">👥</div>
                            <div class="empty-state-text">暂无用户数据</div>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📊 用户统计</h2>
    </div>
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
                <div class="stat-icon green">✅</div>
                <div>
                    <div class="stat-title">正常用户</div>
                    <div class="stat-value"><?php echo $db->querySingle("SELECT COUNT(id) FROM users WHERE is_active = 1 OR is_active IS NULL"); ?></div>
                </div>
            </div>
            <div class="stat-change">活跃用户</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon danger">🚫</div>
                <div>
                    <div class="stat-title">封禁用户</div>
                    <div class="stat-value"><?php echo $db->querySingle("SELECT COUNT(id) FROM users WHERE is_active = 0"); ?></div>
                </div>
            </div>
            <div class="stat-change negative">被封禁</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon purple">📅</div>
                <div>
                    <div class="stat-title">今日注册</div>
                    <div class="stat-value"><?php echo $db->querySingle("SELECT COUNT(id) FROM users WHERE DATE(created_at) = DATE('now')"); ?></div>
                </div>
            </div>
            <div class="stat-change">新增用户</div>
        </div>
    </div>
</div>
