<div class="card">
    <div class="card-header">
        <h2 class="card-title">⚙️ 系统设置</h2>
    </div>
    <form action="dashboard.php?page=settings" method="post">
        <input type="hidden" name="action" value="update_settings">
        
        <div class="form-group">
            <label class="form-label">网站名称</label>
            <input type="text" name="site_name" class="form-input" value="<?php echo htmlspecialchars($site_name); ?>" required>
        </div>
        
        <div class="form-group">
            <label class="form-label">网站描述</label>
            <textarea name="site_description" class="form-textarea" placeholder="请输入网站描述"><?php echo htmlspecialchars($site_description); ?></textarea>
        </div>
        
        <div class="form-group">
            <label class="form-label">每位用户允许参与次数（设置为0则为无限制）</label>
            <input type="number" name="max_participations" class="form-input" value="<?php echo htmlspecialchars($max_participations); ?>" min="0" required>
        </div>
        
        <div class="form-group">
            <div class="form-checkbox">
                <input type="checkbox" name="enable_registration" id="enable_registration" <?php echo $enable_registration === '1' ? 'checked' : ''; ?>>
                <label for="enable_registration">启用用户注册</label>
            </div>
        </div>
        
        <div class="form-group">
            <div class="form-checkbox">
                <input type="checkbox" name="enable_template_creation" id="enable_template_creation" <?php echo $enable_template_creation === '1' ? 'checked' : ''; ?>>
                <label for="enable_template_creation">启用模板创建功能</label>
            </div>
        </div>
        
        <button type="submit" class="btn btn-primary">保存设置</button>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">📊 系统信息</h2>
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
                <div class="stat-icon purple">🧧</div>
                <div>
                    <div class="stat-title">红包总数</div>
                    <div class="stat-value"><?php echo $total_user_qrs; ?></div>
                </div>
            </div>
            <div class="stat-change">用户红包</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">💾 数据库信息</h2>
    </div>
    <div style="color: #4a5568; line-height: 1.8;">
        <p style="margin-bottom: 12px;"><strong>数据库路径：</strong> <?php echo htmlspecialchars($db_path); ?></p>
        <p style="margin-bottom: 12px;"><strong>数据库大小：</strong> <?php echo round(filesize($db_path) / 1024, 2); ?> KB</p>
        <p style="margin-bottom: 12px;"><strong>PHP版本：</strong> <?php echo PHP_VERSION; ?></p>
        <p style="margin-bottom: 12px;"><strong>SQLite版本：</strong> <?php echo SQLite3::version()['versionString']; ?></p>
        <p><strong>服务器时间：</strong> <?php echo date('Y-m-d H:i:s'); ?></p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">🔧 系统维护</h2>
    </div>
    <div style="color: #4a5568; line-height: 1.8;">
        <p style="margin-bottom: 12px;">• 定期清理过期数据，保持数据库性能</p>
        <p style="margin-bottom: 12px;">• 监控系统资源使用情况，及时扩容</p>
        <p style="margin-bottom: 12px;">• 定期备份数据库和上传文件</p>
        <p style="margin-bottom: 12px;">• 检查系统日志，及时发现异常</p>
        <p>• 保持系统和依赖库的更新</p>
    </div>
</div>
