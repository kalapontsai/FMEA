<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RPN 風險評估說明 - FMEA 系統</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f5f5; font-size: 14px; line-height: 1.6; }
        
        .header { background: #2c3e50; color: white; padding: 0.75rem 1rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; }
        .header h1 { font-size: 1.25rem; }
        .header a { color: white; text-decoration: none; background: #3498db; padding: 0.4rem 0.75rem; border-radius: 4px; font-size: 0.9rem; }
        
        .main { padding: 1rem; max-width: 900px; margin: 0 auto; }
        
        .card { background: white; border-radius: 8px; padding: 1.5rem; margin-bottom: 1rem; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        .card h2 { color: #2c3e50; margin-bottom: 1rem; font-size: 1.1rem; border-bottom: 2px solid #3498db; padding-bottom: 0.5rem; }
        .card h3 { color: #34495e; margin: 1rem 0 0.5rem; font-size: 1rem; }
        .card p { margin-bottom: 0.75rem; color: #555; }
        
        .formula { background: #2c3e50; color: white; padding: 1.5rem; border-radius: 8px; text-align: center; margin: 1rem 0; font-size: 1.5rem; font-weight: bold; }
        .formula span { color: #f39c12; }
        
        table { width: 100%; border-collapse: collapse; margin: 1rem 0; font-size: 0.9rem; }
        th, td { padding: 0.75rem; text-align: left; border: 1px solid #ddd; }
        th { background: #34495e; color: white; }
        tr:nth-child(even) { background: #f8f9fa; }
        
        .risk-low { background: #d4edda; color: #155724; }
        .risk-medium { background: #fff3cd; color: #856404; }
        .risk-high { background: #f8d7da; color: #721c24; }
        
        .badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 4px; font-weight: bold; margin: 0.25rem; }
        
        .example { background: #f8f9fa; padding: 1rem; border-radius: 4px; border-left: 4px solid #3498db; margin: 1rem 0; }
        .example-title { font-weight: bold; color: #3498db; margin-bottom: 0.5rem; }
        
        .back-link { display: inline-block; margin-top: 1rem; color: #3498db; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        
        /* Responsive */
        @media (max-width: 768px) {
            body { font-size: 13px; }
            .header { padding: 0.5rem 0.75rem; }
            .main { padding: 0.5rem; }
            .card { padding: 1rem; margin-bottom: 0.75rem; }
            .formula { font-size: 1.1rem; padding: 1rem; }
            table { font-size: 0.85rem; display: block; overflow-x: auto; }
            th, td { padding: 0.5rem; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>RPN 風險評估說明</h1>
        <a href="index.php">返回 FMEA</a>
    </div>
    
    <div class="main">
        <div class="card">
            <h2>什麼是 RPN？</h2>
            <p>RPN（Risk Priority Number，風險優先指數）是用於 FMEA 中量化風險程度的重要指標。</p>
            <p>它幫助我們判斷哪些失效模式需要優先處理，讓改善資源能夠集中在最關鍵的問題上。</p>
        </div>
        
        <div class="card">
            <h2>計算公式</h2>
            <div class="formula">
                RPN = <span>S</span> × <span>O</span> × <span>D</span>
            </div>
            <table>
                <tr>
                    <th>因素</th>
                    <th>全名</th>
                    <th>中文</th>
                    <th>說明</th>
                    <th>範圍</th>
                </tr>
                <tr>
                    <td><strong>S</strong></td>
                    <td>Severity</td>
                    <td>嚴重度</td>
                    <td>失效後果的嚴重程度</td>
                    <td>1 ~ 10</td>
                </tr>
                <tr>
                    <td><strong>O</strong></td>
                    <td>Occurrence</td>
                    <td>發生率</td>
                    <td>失效發生的頻率</td>
                    <td>1 ~ 10</td>
                </tr>
                <tr>
                    <td><strong>D</strong></td>
                    <td>Detection</td>
                    <td>偵測率</td>
                    <td>失效被發現的難度</td>
                    <td>1 ~ 10</td>
                </tr>
            </table>
        </div>
        
        <div class="card">
            <h2>各因素評分標準</h2>
            
            <h3>S - 嚴重度（Severity）</h3>
            <table>
                <tr><th>分數</th><th>說明</th></tr>
                <tr><td>1</td><td>無嚴重後果</td></tr>
                <tr><td>2-3</td><td>輕微不便</td></tr>
                <tr><td>4-5</td><td>影響產品功能但不危害安全</td></tr>
                <tr><td>6-7</td><td>產品功能喪失，非安全性問題</td></tr>
                <tr><td>8-9</td><td>潛在安全問題</td></tr>
                <tr><td>10</td><td>法規或安全違規，無法預防</td></tr>
            </table>
            
            <h3>O - 發生率（Occurrence）</h3>
            <table>
                <tr><th>分數</th><th>說明</th></tr>
                <tr><td>1</td><td>幾乎不可能發生</td></tr>
                <tr><td>2-3</td><td>低發生率</td></tr>
                <tr><td>4-5</td><td>中等發生率</td></tr>
                <tr><td>6-7</td><td>高發生率</td></tr>
                <tr><td>8-9</td><td>非常高發生率</td></tr>
                <tr><td>10</td><td>幾乎肯定會發生</td></tr>
            </table>
            
            <h3>D - 偵測率（Detection）</h3>
            <table>
                <tr><th>分數</th><th>說明</th></tr>
                <tr><td>1</td><td>幾乎肯定能偵測</td></tr>
                <tr><td>2-3</td><td>高偵測能力</td></tr>
                <tr><td>4-5</td><td>中等偵測能力</td></tr>
                <tr><td>6-7</td><td>低偵測能力</td></tr>
                <tr><td>8-9</td><td>非常低偵測能力</td></tr>
                <tr><td>10</td><td>幾乎無法偵測</td></tr>
            </table>
        </div>
        
        <div class="card">
            <h2>RPN 風險等級</h2>
            <p>RPN 範圍：1 ~ 1000</p>
            
            <table>
                <tr>
                    <th>RPN 範圍</th>
                    <th>風險等級</th>
                    <th>建議行動</th>
                </tr>
                <tr class="risk-low">
                    <td>1 - 49</td>
                    <td><span class="badge risk-low">低風險</span></td>
                    <td>可接受，記錄監控即可</td>
                </tr>
                <tr class="risk-medium">
                    <td>50 - 99</td>
                    <td><span class="badge risk-medium">中風險</span></td>
                    <td>建議改善，列入追蹤</td>
                </tr>
                <tr class="risk-high">
                    <td>100+</td>
                    <td><span class="badge risk-high">高風險</span></td>
                    <td>必須立即採取行動改善</td>
                </tr>
            </table>
        </div>
        
        <div class="card">
            <h2>計算範例</h2>
            
            <div class="example">
                <div class="example-title">範例：滴水接頭漏水問題</div>
                <p><strong>嚴重度 (S) = 8</strong>：漏水造成地面濕滑，可能有人員跌倒風險</p>
                <p><strong>發生率 (O) = 3</strong>：每週約發生 1-2 次</p>
                <p><strong>偵測率 (D) = 5</strong>：漏水後約 2-3 小時才會被發現</p>
                <p><strong>RPN = 8 × 3 × 5 = 120</strong></p>
                <p><span class="badge risk-high">高風險 - 需要立即改善</span></p>
            </div>
            
            <div class="example">
                <div class="example-title">範例：外包裝輕微刮痕</div>
                <p><strong>嚴重度 (S) = 2</strong>：僅外觀瑕疵，不影響功能</p>
                <p><strong>發生率 (O) = 4</strong>：約 5% 產品有此問題</p>
                <p><strong>偵測率 (D) = 3</strong>：出貨前檢查可發現</p>
                <p><strong>RPN = 2 × 4 × 3 = 24</strong></p>
                <p><span class="badge risk-low">低風險 - 可接受</span></p>
            </div>
        </div>
        
        <div class="card">
            <h2>RPN 的限制</h2>
            <p>使用 RPN 時應注意以下限制：</p>
            <ul style="margin: 0.5rem 0 0.5rem 1.5rem; color: #555;">
                <li><strong>尺度不均</strong>：S=10, O=1, D=1 與 S=1, O=10, D=1 的 RPN 都是 10，但風險特性完全不同</li>
                <li><strong>主觀性</strong>：評分可能因人而異，建議團隊共同討論決定</li>
                <li><strong>需定期更新</strong>：隨著改善措施實施，RPN 應重新評估</li>
            </ul>
            <p><strong>建議</strong>：除了 RPN 數值外，也應綜合考慮各因素的絕對值，特別是嚴重度較高（≥8）的項目應優先處理。</p>
        </div>
        
        <a href="index.php" class="back-link">← 返回 FMEA 系統</a>
    </div>
</body>
</html>
