/**
 * menu-loader.js (Đã sửa lỗi active menu và đường dẫn)
 * Tự động chèn thanh menu ngang + CSS vào bất kỳ trang HTML nào.
 */

(function () {
  'use strict';

  /**
   * Đánh dấu menu active (cả menu cha và menu con đang mở).
   */
  function applyActiveStates(container) {
    const currentFile = window.location.pathname.split('/').pop().toLowerCase();
    if (!currentFile) return;

    let foundActive = false;

    // Duyệt qua tất cả các thẻ a trong menu dropdown để tìm trang hiện tại
    container.querySelectorAll('.menu-dropdown a').forEach(function (link) {
      const hrefAttr = link.getAttribute('href');
      if (!hrefAttr || hrefAttr === '#') return;

      const linkFile = hrefAttr.split('/').pop().toLowerCase();

      if (linkFile === currentFile) {
        // 1. Active menu con (thẻ li chứa link)
        const liItem = link.closest('li');
        if (liItem) {
          liItem.classList.add('active');
        }

        // 2. Active menu cha tương ứng chứa nó
        const parentMenu = link.closest('.menu');
        if (parentMenu) {
          parentMenu.classList.add('active');
          foundActive = true;
        }
      }
    });

    // Fallback phòng hờ trường hợp trang hiện tại không có trong menu con nhưng thuộc nhóm menu nào đó
    if (!foundActive) {
      const path = currentFile;
      let activeKey = null;

      if (path.includes('hethong') || path.includes('phanquyen') || path.includes('nhatky') || path.includes('saoluu') || path.includes('thongtin')) {
        activeKey = 'hethong';
      } else if (path.includes('danhmuc')) {
        activeKey = 'danhmuc';
      } else if (path.includes('giuong') || path.includes('index')) {
        activeKey = 'giuongbenh';
      } else if (path.includes('tiepnhan') || path.includes('xuatvien')) {
        activeKey = 'tiepnhan';
      } else if (path.includes('lich') || path.includes('truc')) {
        activeKey = 'lichtruc';
      } else if (path.includes('biendong') || path.includes('canhbao')) {
        activeKey = 'biendong';
      } else if (path.includes('baocao')) {
        activeKey = 'baocao';
      }

      if (activeKey) {
        const parentMenu = container.querySelector(`.menu[data-menu="${activeKey}"]`);
        if (parentMenu) parentMenu.classList.add('active');
      }
    }
  }

  /**
   * Tải nội dung menu.php và chèn vào placeholder.
   */
  function loadMenu() {
    const placeholder = document.getElementById('menu-placeholder');
    if (!placeholder) {
      console.warn('[menu-loader] Không tìm thấy #menu-placeholder trong trang.');
      return;
    }

    // ĐÃ SỬA: Chuyển từ ../menu.html thành ../menu.php
    fetch('../menu.php')
      .then(function (res) {
        if (!res.ok) throw new Error('Không tải được menu.php: ' + res.status);
        return res.text();
      })
      .then(function (html) {
        placeholder.innerHTML = html;
        applyActiveStates(placeholder);
      })
      .catch(function (err) {
        console.error('[menu-loader]', err);
        placeholder.innerHTML =
          '<div style="padding:8px;color:#c42b1c;font-size:12px;">' +
          'Không tải được menu. Vui lòng kiểm tra file ../menu.php.</div>';
      });
  }

  // Chạy sau khi DOM đã sẵn sàng
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', loadMenu);
  } else {
    loadMenu();
  }
})();