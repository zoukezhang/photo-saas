<div class="card">
    <div class="card-header">
        <h2 class="card-title">🔒 IP封禁管理</h2>
    </div>
    <form action="dashboard.php?page=security" method="post" style="margin-bottom: 24px;">
        <input type="hidden" name="action" value="ban_ip">
        <div style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
            <div style="flex: 1; min-width: 200px;">
                <label class="form-label">IP地址</label>
                <input type="text" name="ip_address" class="form-input" placeholder="例如: 192.168.1.100" required>
            </div>
            <div style="flex: 2; min-width: 300px;">
                <label class="form-label">封禁原因</label>
                <input type="text" name="ban_reason" class="form-input" placeholder="例如: 恶意使用">
            </div>
            <button type="submit" class="btn btn-danger" style="white-space: nowrap;">封禁IP</button>
        </div>
    </form>

    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>IP地址</th>
                <th>封禁原因</th>
                <th>封禁时间</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($banned_ips)): ?>
                <tr>
                    <td colspan="5">
                        <div class="empty-state">
                            <div class="empty-state-icon">🔒</div>
                            <div class="empty-state-text">暂无封禁IP</div>
                        </div>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($banned_ips as $ban): ?>
                <tr>
                    <td><?php echo $ban['id']; ?></td>
                    <td><code style="background: #f7fafc; padding: 4px 8px; border-radius: 4px;"><?php echo htmlspecialchars($ban['ip_address']); ?></code></td>
                    <td><?php echo htmlspecialchars($ban['reason'] ?? '无'); ?></td>
                    <td><?php echo htmlspecialchars($ban['banned_at']); ?></td>
                    <td>
                        <form action="dashboard.php?page=security" method="post" style="display: inline;">
                            <input type="hidden" name="action" value="unban_ip">
                            <input type="hidden" name="ban_id" value="<?php echo $ban['id']; ?>">
                            <button type="submit" class="btn btn-success btn-sm" onclick="return confirm('确定要解封此IP吗？');">解封</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📊 安全统计</h2>
    </div>
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon blue">🔒</div>
                <div>
                    <div class="stat-title">封禁IP数</div>
                    <div class="stat-value"><?php echo count($banned_ips); ?></div>
                </div>
            </div>
            <div class="stat-change">已封禁</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon green">👥</div>
                <div>
                    <div class="stat-title">封禁用户</div>
                    <div class="stat-value"><?php echo $db->querySingle("SELECT COUNT(id) FROM users WHERE is_active = 0"); ?></div>
                </div>
            </div>
            <div class="stat-change negative">被封禁</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon orange">🌍</div>
                <div>
                    <div class="stat-title">独立访客</div>
                    <div class="stat-value"><?php echo $unique_visitors; ?></div>
                </div>
            </div>
            <div class="stat-change">UV 访客</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon purple">📈</div>
                <div>
                    <div class="stat-title">总访问量</div>
                    <div class="stat-value"><?php echo $total_visits; ?></div>
                </div>
            </div>
            <div class="stat-change">PV 访问</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">🛡️ 安全建议</h2>
    </div>
    <div style="color: #4a5568; line-height: 1.8;">
        <p style="margin-bottom: 12px;">• 定期检查封禁IP列表，确保没有误封</p>
        <p style="margin-bottom: 12px;">• 监控异常访问行为，及时封禁恶意IP</p>
        <p style="margin-bottom: 12px;">• 建议定期备份数据库，防止数据丢失</p>
        <p style="margin-bottom: 12px;">• 保持系统和依赖库的更新，修复安全漏洞</p>
        <p>• 设置强密码，定期更换管理员密码</p>
    </div>
</div>
