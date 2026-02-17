<div class="card">
    <div class="card-header">
        <h2 class="card-title">🎨 模板列表</h2>
    </div>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>预览</th>
                <th>名称</th>
                <th>创建者</th>
                <th>创建时间</th>
                <th>状态</th>
                <th>红包</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $templates_result = $db->query("SELECT t.*, u.name as user_name FROM photo_templates t LEFT JOIN users u ON t.user_id = u.id ORDER BY t.created_at DESC LIMIT 50");
            $has_templates = false;
            while ($template = $templates_result->fetchArray(SQLITE3_ASSOC)):
                $has_templates = true;
            ?>
            <tr>
                <td><?php echo $template['id']; ?></td>
                <td>
                    <?php if (!empty($template['photo_url'])): ?>
                        <img src="<?php echo htmlspecialchars($template['photo_url']); ?>" alt="模板预览" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2260%22 height=%2260%22%3E%3Crect fill=%22%23f7fafc%22 width=%2260%22 height=%2260%22/%3E%3Ctext fill=%22%23a0aec0%22 font-size=%2212%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3E暂无图片%3C/text%3E%3C/svg%3E';">
                    <?php else: ?>
                        <div style="width: 60px; height: 60px; background: #f7fafc; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #a0aec0; font-size: 12px;">暂无图片</div>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($template['title'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($template['user_name'] ?? '系统'); ?></td>
                <td><?php echo date('Y-m-d H:i', strtotime($template['created_at'])); ?></td>
                <td>
                    <?php if ($template['is_public']): ?>
                        <span class="badge success">公开</span>
                    <?php else: ?>
                        <span class="badge warning">私密</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($template['enable_red_packet']) && $template['enable_red_packet']): ?>
                        <span class="badge success">🧧 已启用</span>
                    <?php else: ?>
                        <span class="badge">未启用</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="?page=templates&action=toggle_template&id=<?php echo $template['id']; ?>&status=<?php echo $template['is_public'] ? '0' : '1'; ?>" class="btn btn-sm <?php echo $template['is_public'] ? 'btn-warning' : 'btn-success'; ?>">
                        <?php echo $template['is_public'] ? '设为私密' : '设为公开'; ?>
                    </a>
                    <form action="dashboard.php?page=templates" method="post" style="display: inline;">
                        <input type="hidden" name="action" value="delete_template">
                        <input type="hidden" name="template_id" value="<?php echo $template['id']; ?>">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('确定要删除此模板吗？');">删除</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
            
            <?php if (!$has_templates): ?>
                <tr>
                    <td colspan="8">
                        <div class="empty-state">
                            <div class="empty-state-icon">🎨</div>
                            <div class="empty-state-text">暂无模板数据</div>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📊 模板统计</h2>
    </div>
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon blue">🎨</div>
                <div>
                    <div class="stat-title">总模板数</div>
                    <div class="stat-value"><?php echo $total_templates; ?></div>
                </div>
            </div>
            <div class="stat-change">所有模板</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon green">🌐</div>
                <div>
                    <div class="stat-title">公开模板</div>
                    <div class="stat-value"><?php echo $public_templates; ?></div>
                </div>
            </div>
            <div class="stat-change">可用模板</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon orange">🔒</div>
                <div>
                    <div class="stat-title">私密模板</div>
                    <div class="stat-value"><?php echo $total_templates - $public_templates; ?></div>
                </div>
            </div>
            <div class="stat-change">私有模板</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon purple">📅</div>
                <div>
                    <div class="stat-title">今日新增</div>
                    <div class="stat-value"><?php echo $db->querySingle("SELECT COUNT(id) FROM photo_templates WHERE DATE(created_at) = DATE('now')"); ?></div>
                </div>
            </div>
            <div class="stat-change">新增模板</div>
        </div>
    </div>
</div>
