<div class="card">
    <div class="card-header">
        <h2 class="card-title">📸 照片列表</h2>
    </div>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th>
                <th>预览</th>
                <th>类型</th>
                <th>用户</th>
                <th>创建时间</th>
                <th>状态</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $photos_result = $db->query("SELECT p.*, u.name as user_name FROM photos p LEFT JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 50");
            $has_photos = false;
            while ($photo = $photos_result->fetchArray(SQLITE3_ASSOC)):
                $has_photos = true;
            ?>
            <tr>
                <td><?php echo $photo['id']; ?></td>
                <td>
                    <?php if (!empty($photo['generated_image_path'])): ?>
                        <img src="<?php echo htmlspecialchars($photo['generated_image_path']); ?>" alt="照片预览" style="width: 60px; height: 60px; object-fit: cover; border-radius: 8px;" onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2260%22 height=%2260%22%3E%3Crect fill=%22%23f7fafc%22 width=%2260%22 height=%2260%22/%3E%3Ctext fill=%22%23a0aec0%22 font-size=%2212%22 x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22%3E暂无图片%3C/text%3E%3C/svg%3E';">
                    <?php else: ?>
                        <div style="width: 60px; height: 60px; background: #f7fafc; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #a0aec0; font-size: 12px;">暂无图片</div>
                    <?php endif; ?>
                </td>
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
                <td>
                    <a href="?page=photos&action=toggle_photo&id=<?php echo $photo['id']; ?>&status=<?php echo $photo['is_public'] ? '0' : '1'; ?>" class="btn btn-sm <?php echo $photo['is_public'] ? 'btn-warning' : 'btn-success'; ?>">
                        <?php echo $photo['is_public'] ? '设为私密' : '设为公开'; ?>
                    </a>
                    <form action="dashboard.php?page=photos" method="post" style="display: inline;">
                        <input type="hidden" name="action" value="delete_photo">
                        <input type="hidden" name="photo_id" value="<?php echo $photo['id']; ?>">
                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('确定要删除此照片吗？');">删除</button>
                    </form>
                </td>
            </tr>
            <?php endwhile; ?>
            
            <?php if (!$has_photos): ?>
                <tr>
                    <td colspan="7">
                        <div class="empty-state">
                            <div class="empty-state-icon">📸</div>
                            <div class="empty-state-text">暂无照片数据</div>
                        </div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📊 照片统计</h2>
    </div>
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon blue">📸</div>
                <div>
                    <div class="stat-title">总照片数</div>
                    <div class="stat-value"><?php echo $total_photos; ?></div>
                </div>
            </div>
            <div class="stat-change">所有照片</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon green">🌐</div>
                <div>
                    <div class="stat-title">公开照片</div>
                    <div class="stat-value"><?php echo $public_photos; ?></div>
                </div>
            </div>
            <div class="stat-change">展示中</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon orange">🔒</div>
                <div>
                    <div class="stat-title">私密照片</div>
                    <div class="stat-value"><?php echo $total_photos - $public_photos; ?></div>
                </div>
            </div>
            <div class="stat-change">私有照片</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon purple">📅</div>
                <div>
                    <div class="stat-title">今日新增</div>
                    <div class="stat-value"><?php echo $db->querySingle("SELECT COUNT(id) FROM photos WHERE DATE(created_at) = DATE('now')"); ?></div>
                </div>
            </div>
            <div class="stat-change">新增照片</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon blue">🤝</div>
                <div>
                    <div class="stat-title">合影照片</div>
                    <div class="stat-value"><?php echo $db->querySingle("SELECT COUNT(id) FROM photos WHERE mode = 'chief_photo'"); ?></div>
                </div>
            </div>
            <div class="stat-change">合影模式</div>
        </div>
        
        <div class="stat-card">
            <div class="stat-header">
                <div class="stat-icon green">🎊</div>
                <div>
                    <div class="stat-title">拜年图</div>
                    <div class="stat-value"><?php echo $db->querySingle("SELECT COUNT(id) FROM photos WHERE mode = 'ai_greeting'"); ?></div>
                </div>
            </div>
            <div class="stat-change">AI生成</div>
        </div>
    </div>
</div>
