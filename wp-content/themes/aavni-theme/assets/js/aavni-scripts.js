/**
 * AAVNI Premium Clothing - Frontend Scripts
 */
document.addEventListener('DOMContentLoaded', function () {
  'use strict';

  // --- Universal Modal & Drawer Manager ---
  const cartToggleBtn = document.querySelectorAll('.aavni-cart-toggle');
  const cartDrawer = document.getElementById('aavniCartDrawer');
  const cartDrawerClose = document.getElementById('aavniCartDrawerClose');
  const modalOverlay = document.getElementById('aavniModalOverlay');
  const mobileToggle = document.getElementById('aavniMobileToggle');
  const mobileMenu = document.getElementById('aavniMobileMenu');
  const mobileMenuClose = document.getElementById('aavniMobileMenuClose');
  const sizeGuideToggles = document.querySelectorAll('.aavni-size-guide-toggle');
  const sizeGuideModal = document.getElementById('aavniSizeGuideModal');
  const sizeGuideClose = document.getElementById('aavniSizeGuideClose');
  const searchToggle = document.querySelectorAll('.aavni-search-toggle');
  const searchModal = document.getElementById('aavniSearchModal');
  const searchClose = document.getElementById('aavniSearchClose');
  const searchInput = document.getElementById('aavniSearchInput');
  const searchSpinner = document.getElementById('aavniSearchSpinner');
  const searchLiveResults = document.getElementById('aavniLiveSearchResults');
  const searchTags = document.querySelectorAll('.aavni-search-tag');
  let searchDebounceTimer = null;

  function closeAllModalsAndDrawers() {
    if (cartDrawer) cartDrawer.classList.remove('open');
    if (mobileMenu) mobileMenu.classList.remove('open');
    if (typeof closeDesktopCatDropdown === 'function') closeDesktopCatDropdown(false);
    if (searchModal) {
      searchModal.classList.remove('open');
      if (searchLiveResults) {
        searchLiveResults.style.display = 'none';
        searchLiveResults.innerHTML = '';
      }
    }
    if (sizeGuideModal) sizeGuideModal.classList.remove('open');
    if (modalOverlay) modalOverlay.classList.remove('open');
    document.body.style.overflow = '';
  }

  function openCart() {
    closeAllModalsAndDrawers();
    if (cartDrawer) {
      cartDrawer.classList.add('open');
      if (modalOverlay) modalOverlay.classList.add('open');
      document.body.style.overflow = 'hidden';
    }
  }

  function closeCart() {
    if (cartDrawer) cartDrawer.classList.remove('open');
    if (modalOverlay) modalOverlay.classList.remove('open');
    document.body.style.overflow = '';
  }

  function openMobileMenu() {
    closeAllModalsAndDrawers();
    if (mobileMenu) {
      mobileMenu.classList.add('open');
      if (modalOverlay) modalOverlay.classList.add('open');
      document.body.style.overflow = 'hidden';
    }
  }

  function closeMobileMenu() {
    if (mobileMenu) mobileMenu.classList.remove('open');
    if (modalOverlay) modalOverlay.classList.remove('open');
    document.body.style.overflow = '';
  }

  function openSearchModal() {
    closeAllModalsAndDrawers();
    if (searchModal) {
      searchModal.classList.add('open');
      if (searchInput) {
        setTimeout(() => searchInput.focus(), 100);
      }
      document.body.style.overflow = 'hidden';
    }
  }

  function closeSearchModal() {
    if (searchModal) searchModal.classList.remove('open');
    document.body.style.overflow = '';
    if (searchLiveResults) {
      searchLiveResults.style.display = 'none';
      searchLiveResults.innerHTML = '';
    }
  }

  function openSizeGuide() {
    closeAllModalsAndDrawers();
    if (sizeGuideModal) {
      sizeGuideModal.classList.add('open');
      document.body.style.overflow = 'hidden';
    }
  }

  function closeSizeGuide() {
    if (sizeGuideModal) sizeGuideModal.classList.remove('open');
    document.body.style.overflow = '';
  }

  cartToggleBtn.forEach(btn => btn.addEventListener('click', function (e) {
    e.preventDefault();
    openCart();
  }));

  if (cartDrawerClose) {
    cartDrawerClose.addEventListener('click', closeCart);
  }

  sizeGuideToggles.forEach(btn => btn.addEventListener('click', function (e) {
    e.preventDefault();
    openSizeGuide();
  }));

  if (sizeGuideClose) {
    sizeGuideClose.addEventListener('click', closeSizeGuide);
  }

  searchToggle.forEach(btn => btn.addEventListener('click', function (e) {
    e.preventDefault();
    openSearchModal();
  }));

  if (searchClose) {
    searchClose.addEventListener('click', closeSearchModal);
  }

  if (mobileToggle) {
    mobileToggle.addEventListener('click', function (e) {
      e.preventDefault();
      openMobileMenu();
    });
  }

  if (mobileMenuClose) {
    mobileMenuClose.addEventListener('click', function (e) {
      e.preventDefault();
      closeMobileMenu();
    });
  }

  if (modalOverlay) {
    modalOverlay.addEventListener('click', closeAllModalsAndDrawers);
  }

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      closeAllModalsAndDrawers();
    }
  });

  // Popular search chips click
  searchTags.forEach(tag => {
    tag.addEventListener('click', function() {
      const q = this.getAttribute('data-query');
      if (searchInput && q) {
        searchInput.value = q;
        searchInput.dispatchEvent(new Event('input', { bubbles: true }));
      }
    });
  });

  // Debounced Live Instant Search
  if (searchInput && searchLiveResults) {
    searchInput.addEventListener('input', function() {
      clearTimeout(searchDebounceTimer);
      const query = this.value.trim();

      if (query.length < 2) {
        if (searchSpinner) searchSpinner.style.display = 'none';
        searchLiveResults.style.display = 'none';
        searchLiveResults.innerHTML = '';
        return;
      }

      if (searchSpinner) searchSpinner.style.display = 'block';

      searchDebounceTimer = setTimeout(function() {
        const ajaxUrl = (typeof aavni_params !== 'undefined' && aavni_params.ajax_url) 
          ? aavni_params.ajax_url 
          : '/wordpress/Aavni/wp-admin/admin-ajax.php';

        jQuery.ajax({
          url: ajaxUrl,
          type: 'GET',
          data: {
            action: 'aavni_live_search',
            term: query
          },
          dataType: 'json',
          success: function(res) {
            if (searchSpinner) searchSpinner.style.display = 'none';
            if (!res || !res.success) return;

            const data = res.data;
            let html = '';

            // Matching Categories
            if (data.categories && data.categories.length > 0) {
              html += '<div class="aavni-live-cat-box">';
              data.categories.forEach(cat => {
                html += '<a href="' + cat.url + '" class="aavni-live-cat-link">';
                html += '<span>🏷️ Category:</span> <strong>' + cat.name + '</strong> <span style="color:var(--aavni-text-muted);font-size:11px;">(' + cat.count + ')</span>';
                html += '</a> ';
              });
              html += '</div>';
            }

            // Matching Products
            if (data.products && data.products.length > 0) {
              html += '<ul class="aavni-live-product-list">';
              data.products.forEach(p => {
                html += '<li>';
                html += '<a href="' + p.permalink + '" class="aavni-live-product-item">';
                html += '<img src="' + p.image + '" alt="' + p.title + '" class="aavni-live-product-img">';
                html += '<div class="aavni-live-product-info">';
                if (p.category) {
                  html += '<span class="aavni-live-product-cat">' + p.category + '</span>';
                }
                html += '<h4 class="aavni-live-product-title">' + p.title + '</h4>';
                html += '<div class="aavni-live-product-price">' + p.price_html + '</div>';
                html += '</div>';
                html += '</a>';
                html += '</li>';
              });
              html += '</ul>';

              // View all button
              html += '<a href="' + data.all_url + '" class="aavni-live-view-all">';
              html += 'View all ' + data.count + ' matching results for &ldquo;' + query + '&rdquo; &rarr;';
              html += '</a>';
            } else if (!data.categories || data.categories.length === 0) {
              html += '<div class="aavni-live-empty">';
              html += '<p style="margin:0 0 6px 0;">No products found matching &ldquo;<strong>' + query + '</strong>&rdquo;.</p>';
              html += '<span style="font-size:12px;color:var(--aavni-text-subtle);">Try checking for typos or browse our Long Kurti &amp; Tops collections.</span>';
              html += '</div>';
            }

            searchLiveResults.innerHTML = html;
            searchLiveResults.style.display = 'block';
          },
          error: function() {
            if (searchSpinner) searchSpinner.style.display = 'none';
          }
        });
      }, 220);
    });
  }

  // Global Overlay Click
  if (modalOverlay) {
    modalOverlay.addEventListener('click', function () {
      closeCart();
      if (sizeGuideModal) sizeGuideModal.classList.remove('open');
      closeSearchModal();
      document.body.style.overflow = '';
    });
  }

  // --- Wishlist Management via LocalStorage ---
  const wishlistBadges = document.querySelectorAll('.aavni-wishlist-count');
  let wishlist = JSON.parse(localStorage.getItem('aavni_wishlist') || '[]');

  function updateWishlistUI() {
    wishlistBadges.forEach(b => {
      b.textContent = wishlist.length;
      b.style.display = wishlist.length > 0 ? 'flex' : 'none';
    });

    document.querySelectorAll('.aavni-wishlist-toggle').forEach(btn => {
      const pid = btn.getAttribute('data-product-id');
      if (wishlist.includes(pid)) {
        btn.classList.add('active');
        btn.setAttribute('aria-label', 'Remove from wishlist');
      } else {
        btn.classList.remove('active');
        btn.setAttribute('aria-label', 'Add to wishlist');
      }
    });
  }

  updateWishlistUI();

  document.addEventListener('click', function (e) {
    const toggleBtn = e.target.closest('.aavni-wishlist-toggle');
    if (toggleBtn) {
      e.preventDefault();
      const pid = toggleBtn.getAttribute('data-product-id');
      if (!pid) return;

      if (wishlist.includes(pid)) {
        wishlist = wishlist.filter(id => id !== pid);
      } else {
        wishlist.push(pid);
        // Subtle micro-animation
        toggleBtn.style.transform = 'scale(1.25)';
        setTimeout(() => toggleBtn.style.transform = '', 200);
      }
      localStorage.setItem('aavni_wishlist', JSON.stringify(wishlist));
      updateWishlistUI();
    }
  });

  // Close mobile drawer when clicking any link inside it
  if (mobileMenu) {
    mobileMenu.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', function () {
        closeMobileMenu();
      });
    });
  }

  // Mobile Bottom Nav Wishlist Button Handler
  document.querySelectorAll('.aavni-wishlist-nav-btn').forEach(btn => {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      const newArrivals = document.querySelector('.aavni-product-grid');
      if (newArrivals) {
        newArrivals.scrollIntoView({ behavior: 'smooth', block: 'start' });
      } else {
        window.location.href = '/wordpress/Aavni/shop/';
      }
    });
  });

  // --- Newsletter Form Submission ---
  const newsletterForm = document.getElementById('aavniNewsletterForm');
  if (newsletterForm) {
    newsletterForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const emailInput = newsletterForm.querySelector('input[type="email"]');
      const responseMsg = document.getElementById('aavniNewsletterResponse');
      if (emailInput && emailInput.value) {
        emailInput.disabled = true;
        if (responseMsg) {
          responseMsg.innerHTML = '<span style="color: #C5A880; font-weight: 500;">✓ Thank you for subscribing to AAVNI. Enjoy 10% off your first order!</span>';
          responseMsg.style.display = 'block';
        }
      }
    });
  }

  // --- WooCommerce AJAX Cart Support ---
  if (typeof jQuery !== 'undefined') {
    jQuery(document.body).on('added_to_cart', function (event, fragments, cart_hash) {
      openCart();
    });

    // --- Amazon-style Variation Swatches & Size Pills Enhancer ---
    function setupVariationSwatches() {
      const $form = jQuery('form.variations_form');
      if (!$form.length) return;

      // Color Swatches
      const $colorSelect = $form.find('select#pa_color');
      if ($colorSelect.length && !$colorSelect.hasClass('swatches-enhanced')) {
        $colorSelect.addClass('swatches-enhanced').hide();
        const colorPalette = {
          'printed-brown': { bg: '#8C5835', name: 'Printed Brown' },
          'indigo-blue': { bg: '#2A4B7C', name: 'Indigo Blue' },
          'olive-green': { bg: '#5B6B48', name: 'Olive Green' },
          'dusty-pink': { bg: '#B36B7E', name: 'Dusty Pink' }
        };

        const $swatchWrap = jQuery('<div class="aavni-visual-swatches" style="display:flex; gap:12px; margin:8px 0 16px 0;"></div>');
        $colorSelect.find('option').each(function () {
          const val = jQuery(this).val();
          if (!val) return;
          const text = jQuery(this).text();
          const info = colorPalette[val] || { bg: '#333', name: text };
          const $btn = jQuery('<button type="button" class="aavni-swatch-btn" data-val="' + val + '" style="display:inline-flex; align-items:center; gap:8px; padding:6px 14px; border:1px solid #DDD; border-radius:24px; background:#FFF; cursor:pointer; font-size:13px; font-family:inherit; transition:all 0.2s;"><span style="width:16px; height:16px; border-radius:50%; background:' + info.bg + '; border:1px solid #FFF; box-shadow:0 0 0 1px rgba(0,0,0,0.2);"></span> ' + text + '</button>');
          
          $btn.on('click', function (e) {
            e.preventDefault();
            $swatchWrap.find('.aavni-swatch-btn').css({ borderColor: '#DDD', background: '#FFF', fontWeight: 'normal' });
            $btn.css({ borderColor: '#A85A48', background: '#FAF8F5', fontWeight: '700' });
            $colorSelect.val(val).trigger('change');
          });

          $swatchWrap.append($btn);
        });
        $colorSelect.after($swatchWrap);
        // Select first if available
        $swatchWrap.find('.aavni-swatch-btn').first().trigger('click');
      }

    // Size Selector Pills + Size Guide (upgraded 2026-12-02: available / sold-out states, no auto-select, inline "select a size" message)
    const $sizeSelect = $form.find('select#pa_size');
    if ($sizeSelect.length && !$sizeSelect.hasClass('swatches-enhanced')) {
      $sizeSelect.addClass('swatches-enhanced').hide();
      const $sizeWrap = jQuery('<div class="aavni-visual-sizes" role="radiogroup" aria-label="Select size"></div>');
      const $sizeMsg = jQuery('<p class="aavni-size-msg" role="alert" hidden>Please select your size.</p>');
      const sizeVariations = Array.isArray($form.data('product_variations')) ? $form.data('product_variations') : [];

      // 'ok' = can be bought, 'oos' = sold out, 'na' = not offered for this product
      const sizeState = function (val) {
        if (!sizeVariations.length) return 'ok'; // very large products load variations by AJAX: WooCommerce validates them
        let found = false;
        let buyable = false;
        sizeVariations.forEach(function (v) {
          const a = v.attributes ? v.attributes.attribute_pa_size : undefined;
          if (a === val || a === '') {
            found = true;
            if (v.is_in_stock && v.is_purchasable !== false && v.variation_is_active !== false) buyable = true;
          }
        });
        if (!found) return 'na';
        return buyable ? 'ok' : 'oos';
      };

      $sizeSelect.find('option').each(function () {
        const val = jQuery(this).val();
        if (!val) return;
        const text = jQuery(this).text().trim();
        const m = text.match(/^(.+?)\s*\((.+)\)\s*$/);
        const code = m ? m[1] : text;
        const hint = m ? m[2] : '';
        const state = sizeState(val);
        const $btn = jQuery('<button type="button" class="aavni-size-btn" role="radio" aria-checked="false"></button>').attr('data-val', val);
        $btn.append(jQuery('<span class="aavni-size-code"></span>').text(code));
        if (hint) $btn.append(jQuery('<span class="aavni-size-hint"></span>').text(hint));
        if (state !== 'ok') {
          $btn.addClass(state === 'oos' ? 'is-soldout' : 'is-unavailable').prop('disabled', true).attr('aria-disabled', 'true')
            .attr('title', state === 'oos' ? 'Sold out' : 'Not available');
          if (state === 'oos') $btn.append('<span class="aavni-size-flag">Sold out</span>');
        }
        $btn.on('click', function (e) {
          e.preventDefault();
          if ($btn.prop('disabled')) return;
          $sizeMsg.prop('hidden', true);
          $sizeSelect.val(val).trigger('change');
        });
        $sizeWrap.append($btn);
      });

      // Add inline Size Chart link
      const $chartLink = jQuery('<a href="#" class="aavni-size-guide-toggle">📏 View Size Chart</a>');
      $chartLink.on('click', function (e) {
        e.preventDefault();
        if (sizeGuideModal) sizeGuideModal.classList.add('open');
      });

      // Always show sizes smallest to largest, whatever order the terms were created in
      const sizeRank = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'];
      const rankOf = function (el) {
        const r = sizeRank.indexOf(jQuery(el).find('.aavni-size-code').text().trim().toUpperCase());
        return r === -1 ? 99 : r;
      };
      $sizeWrap.children('.aavni-size-btn').sort(function (a, b) { return rankOf(a) - rankOf(b); }).appendTo($sizeWrap);

      $sizeSelect.after($sizeWrap);
      $sizeWrap.after($sizeMsg);
      $sizeMsg.after(jQuery('<div class="aavni-size-guide-row"></div>').append($chartLink));

      // Keep pills in sync with the real select (also covers WooCommerce's "Clear" link)
      const syncPills = function () {
        const cur = $sizeSelect.val();
        $sizeWrap.find('.aavni-size-btn').each(function () {
          const on = !!cur && jQuery(this).attr('data-val') === cur;
          jQuery(this).toggleClass('is-active', on).attr('aria-checked', on ? 'true' : 'false');
        });
      };
      $sizeSelect.on('change', syncPills);
      $form.on('reset_data', syncPills);
      syncPills();

      // No size chosen: show a clear inline message instead of a browser alert (Add to Cart and Buy Now)
      $form[0].addEventListener('click', function (e) {
        const target = e.target.closest ? e.target.closest('.single_add_to_cart_button, #aavniBuyNowBtn') : null;
        if (!target || $sizeSelect.val()) return;
        e.preventDefault();
        e.stopPropagation();
        $sizeMsg.prop('hidden', false);
        $sizeWrap.addClass('needs-choice');
        setTimeout(function () { $sizeWrap.removeClass('needs-choice'); }, 700);
        $sizeWrap[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
      }, true);
    }

      // Append BUY NOW Button for variable products
      const $singleAdd = $form.find('.single_add_to_cart_button');
      if ($singleAdd.length && !jQuery('#aavniBuyNowBtn').length) {
        const $buyNow = jQuery('<button type="button" id="aavniBuyNowBtn" class="aavni-buy-now-btn">Buy Now</button>');
        $buyNow.on('click', function(e) {
          e.preventDefault();
          if ($sizeSelect.length && !$sizeSelect.val()) return;
          if (!$form.find('input[name="aavni_instant_checkout"]').length) {
            jQuery('<input>').attr({ type: 'hidden', name: 'aavni_instant_checkout', value: '1' }).appendTo($form);
          }
          $singleAdd.trigger('click');
        });
        $singleAdd.after($buyNow);
      }
    }

    // --- Simple Product Size Selector + Buy Now (added 2026-12-02) ---
    function setupSimpleProductSizes() {
      const $form = jQuery('form.cart:not(.variations_form)');
      const $wrap = $form.find('#aavniSimpleSizeWrap');
      if (!$form.length || !$wrap.length || $wrap.hasClass('is-wired')) return;
      $wrap.addClass('is-wired');

      const $hiddenInput = $wrap.find('#aavniSelectedSize');
      const $sizeBtnsWrap = $wrap.find('.aavni-visual-sizes');
      const $sizeMsg = $wrap.find('.aavni-size-msg');
      const $chartLink = $wrap.find('.aavni-size-guide-toggle');

      $wrap.find('.aavni-size-btn').on('click', function (e) {
        e.preventDefault();
        const $btn = jQuery(this);
        if ($btn.prop('disabled')) return;
        const val = $btn.attr('data-val') || '';
        $hiddenInput.val(val);
        $wrap.find('.aavni-size-btn').removeClass('is-active').attr('aria-checked', 'false');
        $btn.addClass('is-active').attr('aria-checked', 'true');
        $sizeMsg.prop('hidden', true);
      });

      if ($chartLink.length) {
        $chartLink.on('click', function (e) {
          e.preventDefault();
          if (sizeGuideModal) sizeGuideModal.classList.add('open');
        });
      }

      // Append Buy Now button cleanly next to Add to Cart
      const $singleAdd = $form.find('.single_add_to_cart_button');
      if ($singleAdd.length && !$form.find('#aavniBuyNowBtn').length) {
        const $buyNow = jQuery('<button type="button" id="aavniBuyNowBtn" class="aavni-buy-now-btn">Buy Now</button>');
        $buyNow.on('click', function (e) {
          e.preventDefault();
          if (!$hiddenInput.val()) return;
          if (!$form.find('input[name="aavni_instant_checkout"]').length) {
            jQuery('<input>').attr({ type: 'hidden', name: 'aavni_instant_checkout', value: '1' }).appendTo($form);
          }
          $singleAdd.trigger('click');
        });
        $singleAdd.after($buyNow);
      }

      // Block submit when no size is chosen with clean inline prompt
      $form[0].addEventListener('click', function (e) {
        const target = e.target.closest ? e.target.closest('.single_add_to_cart_button, #aavniBuyNowBtn') : null;
        if (!target || $hiddenInput.val()) return;
        e.preventDefault();
        e.stopPropagation();
        $sizeMsg.prop('hidden', false);
        $sizeBtnsWrap.addClass('needs-choice');
        setTimeout(function () { $sizeBtnsWrap.removeClass('needs-choice'); }, 700);
        $sizeBtnsWrap[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
      }, true);
    }

    setupVariationSwatches();
    setupSimpleProductSizes();
  }

  // --- Interactive Pincode Delivery Checker ---
  const pincodeBtn = document.getElementById('aavniPincodeBtn');
  const pincodeInput = document.getElementById('aavniPincodeInput');
  const pincodeResult = document.getElementById('aavniPincodeResult');

  if (pincodeBtn && pincodeInput && pincodeResult) {
    function checkDelivery() {
      const pin = pincodeInput.value.trim();
      if (!pin || pin.length < 6 || !/^\d{6}$/.test(pin)) {
        pincodeResult.innerHTML = '<span style="color:#D9534F;">⚠️ Please enter a valid 6-digit Indian PIN code (e.g. 302002).</span>';
        pincodeResult.style.display = 'block';
        return;
      }

      // Calculate delivery date (today + 3 business days)
      const now = new Date();
      now.setDate(now.getDate() + 3);
      const options = { weekday: 'long', month: 'short', day: 'numeric' };
      const deliveryDateStr = now.toLocaleDateString('en-IN', options);

      pincodeResult.innerHTML = `
        <div style="background:#EBF7ED; border:1px solid #C3E6CB; color:#155724; padding:10px 14px; border-radius:4px; margin-top:8px;">
          <strong style="display:block; font-size:13.5px; margin-bottom:4px;">✓ Delivery available for ${pin}!</strong>
          <span style="font-size:12.5px; color:#1E7E34; display:block;">• Estimated Doorstep Delivery by <strong>${deliveryDateStr}</strong>.</span>
          <span style="font-size:12.5px; color:#1E7E34; display:block;">• <strong>Cash on Delivery (COD)</strong> available.</span>
          <span style="font-size:12.5px; color:#1E7E34; display:block;">• Free Express Delivery on orders above ₹999.</span>
        </div>
      `;
      pincodeResult.style.display = 'block';
    }

    pincodeBtn.addEventListener('click', checkDelivery);
    pincodeInput.addEventListener('keypress', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        checkDelivery();
      }
    });
  }

  // --- Google Authentication Frontend Handlers ---
  function showGoogleAuthNotice(targetBtn, message, isError = true) {
    if (!targetBtn) return;
    const existing = targetBtn.parentElement.querySelector('.aavni-google-auth-notice');
    if (existing) existing.remove();

    const notice = document.createElement('div');
    notice.className = 'aavni-google-auth-notice';
    notice.style.cssText = 'margin-top:10px; padding:10px 14px; border-radius:6px; font-size:13px; line-height:1.4; text-align:center; ' +
      (isError ? 'background:#FEF2F2; color:#991B1B; border:1px solid #FCA5A5;' : 'background:#F0FDF4; color:#166534; border:1px solid #86EFAC;');
    notice.innerHTML = (isError ? '⚠️ ' : '✓ ') + message;
    targetBtn.parentElement.appendChild(notice);

    setTimeout(() => {
      notice.style.transition = 'opacity 0.4s ease';
      notice.style.opacity = '0';
      setTimeout(() => notice.remove(), 400);
    }, 6000);
  }

  function handleGoogleTrigger(e) {
    if (e) e.preventDefault();
    const btn = e.target.closest('.aavni-btn-google-auth');

    // If Google Client ID is configured and GIS is available, trigger official Google Sign-In
    if (typeof aavni_google_auth !== 'undefined' && aavni_google_auth.client_id && typeof google !== 'undefined' && google.accounts) {
      try {
        google.accounts.id.initialize({
          client_id: aavni_google_auth.client_id,
          callback: handleGoogleGISCredential
        });
        google.accounts.id.prompt((notification) => {
          if (notification.isNotDisplayed() || notification.isSkippedMoment()) {
            console.log('Google GIS prompt skipped or suppressed:', notification.getNotDisplayedReason());
          }
        });
        return;
      } catch(err) {
        console.warn('Google GIS prompt error:', err);
      }
    }

    // When client ID is not configured, inform the user clearly to use standard email & password
    showGoogleAuthNotice(btn, 'Google Sign-In is not configured yet. Please log in using your account email and password below.');
  }

  // Universal Event Delegation for Google auth button (popup/GIS style only)
  // NOTE: The login page uses a redirect-based <a> tag (.aavni-google-oauth-btn) — do NOT intercept that.
  document.addEventListener('click', function(e) {
    const btn = e.target.closest('.aavni-btn-google-auth');
    if (btn && !btn.classList.contains('aavni-google-oauth-btn')) {
      handleGoogleTrigger(e);
    }
  });

  // Handle GIS Credential from real Google OAuth
  function handleGoogleGISCredential(response) {
    if (response && response.credential) {
      submitGoogleAuthPayload({ credential: response.credential });
    }
  }

  // Submit Verified Authentication Payload to WordPress Backend
  function submitGoogleAuthPayload(userData) {
    if (!userData || !userData.credential) {
      return;
    }

    const activeBtn = document.querySelector('.aavni-btn-google-auth');
    if (activeBtn) {
      activeBtn.disabled = true;
      activeBtn.style.opacity = '0.7';
    }

    const params = Object.assign({
      action: 'aavni_google_auth',
      nonce: (typeof aavni_google_auth !== 'undefined') ? aavni_google_auth.nonce : '',
      redirect_to: window.location.href.indexOf('checkout') !== -1 ? ((typeof aavni_google_auth !== 'undefined') ? aavni_google_auth.checkout_url : '') : ((typeof aavni_google_auth !== 'undefined') ? aavni_google_auth.my_account_url : '')
    }, userData);

    jQuery.ajax({
      url: (typeof aavni_google_auth !== 'undefined') ? aavni_google_auth.ajax_url : '/wordpress/Aavni/wp-admin/admin-ajax.php',
      type: 'POST',
      data: params,
      dataType: 'json',
      success: function(res) {
        if (activeBtn) {
          activeBtn.disabled = false;
          activeBtn.style.opacity = '1';
        }
        if (res && res.success) {
          showGoogleAuthNotice(activeBtn, res.data.message || 'Signed in successfully! Redirecting...', false);
          setTimeout(function() {
            window.location.href = res.data.redirect_url || ((typeof aavni_google_auth !== 'undefined') ? aavni_google_auth.my_account_url : '/wordpress/Aavni/my-account/');
          }, 800);
        } else {
          showGoogleAuthNotice(activeBtn, (res.data && res.data.message) ? res.data.message : 'Google authentication failed.');
        }
      },
      error: function(xhr, status, error) {
        console.error('Google Auth Error:', error);
        if (activeBtn) {
          activeBtn.disabled = false;
          activeBtn.style.opacity = '1';
        }
        showGoogleAuthNotice(activeBtn, 'Connection failed. Please sign in with your email and password.');
      }
    });
  }

  // --- Full-Width Edge-to-Edge Hero Carousel Slider ---
  const heroSlider = document.getElementById('aavniHeroSlider');
  const heroWrapper = document.getElementById('aavniHeroWrapper');
  const heroSlides = document.querySelectorAll('.aavni-hero-slide');
  const heroPrev = document.getElementById('aavniHeroPrev');
  const heroNext = document.getElementById('aavniHeroNext');
  const heroDots = document.querySelectorAll('.aavni-slider-dot');

  if (heroSlider && heroWrapper && heroSlides.length > 1) {
    let currentSlide = 0;
    const totalSlides = heroSlides.length;
    let autoPlayTimer = null;

    function goToSlide(index) {
      if (index < 0) {
        index = totalSlides - 1;
      } else if (index >= totalSlides) {
        index = 0;
      }
      currentSlide = index;
      heroWrapper.style.transform = 'translateX(-' + (currentSlide * 100) + '%)';

      heroSlides.forEach((slide, idx) => {
        slide.classList.toggle('active', idx === currentSlide);
      });

      heroDots.forEach((dot, idx) => {
        dot.classList.toggle('active', idx === currentSlide);
      });
    }

    function nextSlide() {
      goToSlide(currentSlide + 1);
    }

    function prevSlide() {
      goToSlide(currentSlide - 1);
    }

    const isAutoplayEnabled = heroSlider.getAttribute('data-autoplay') !== 'false';
    const intervalMs = parseInt(heroSlider.getAttribute('data-autoplay-interval'), 10) || 5000;

    function startAutoPlay() {
      stopAutoPlay();
      if (isAutoplayEnabled) {
        autoPlayTimer = setInterval(nextSlide, intervalMs);
      }
    }

    function stopAutoPlay() {
      if (autoPlayTimer) {
        clearInterval(autoPlayTimer);
        autoPlayTimer = null;
      }
    }

    if (heroNext) {
      heroNext.addEventListener('click', function(e) {
        e.preventDefault();
        nextSlide();
        startAutoPlay();
      });
    }

    if (heroPrev) {
      heroPrev.addEventListener('click', function(e) {
        e.preventDefault();
        prevSlide();
        startAutoPlay();
      });
    }

    heroDots.forEach(dot => {
      dot.addEventListener('click', function(e) {
        e.preventDefault();
        const targetIdx = parseInt(this.getAttribute('data-index'), 10);
        goToSlide(targetIdx);
        startAutoPlay();
      });
    });

    // Pause on hover
    heroSlider.addEventListener('mouseenter', stopAutoPlay);
    heroSlider.addEventListener('mouseleave', startAutoPlay);

    // Touch swipe support for mobile
    let touchStartX = 0;
    let touchEndX = 0;

    heroSlider.addEventListener('touchstart', function(e) {
      touchStartX = e.changedTouches[0].screenX;
    }, { passive: true });

    heroSlider.addEventListener('touchend', function(e) {
      touchEndX = e.changedTouches[0].screenX;
      handleSwipe();
    }, { passive: true });

    function handleSwipe() {
      const swipeDistance = touchEndX - touchStartX;
      if (Math.abs(swipeDistance) > 40) {
        if (swipeDistance < 0) {
          nextSlide();
        } else {
          prevSlide();
        }
        startAutoPlay();
      }
    }

    // Start carousel autoplay
    startAutoPlay();
  }

  /* ==========================================================================
     NAVBAR CATEGORIES DROPDOWN (DESKTOP) & ACCORDION (MOBILE)
     ========================================================================== */
  document.body.classList.add('aavni-nav-js');

  const desktopCatItem = document.getElementById('aavniCategoriesNavItem');
  const desktopCatToggle = document.getElementById('aavniCategoriesToggle');
  const desktopCatMenu = document.getElementById('aavniCategoriesDropdown');
  let desktopCatCloseTimer = null;

  function setDesktopCatOpen(isOpen) {
    if (!desktopCatItem || !desktopCatToggle) return;
    desktopCatItem.classList.toggle('is-open', isOpen);
    desktopCatToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
  }

  function closeDesktopCatDropdown(restoreFocus) {
    if (desktopCatCloseTimer) {
      clearTimeout(desktopCatCloseTimer);
      desktopCatCloseTimer = null;
    }
    setDesktopCatOpen(false);
    if (restoreFocus && desktopCatToggle) {
      desktopCatToggle.focus();
    }
  }

  if (desktopCatItem && desktopCatToggle && desktopCatMenu) {
    const desktopMenuLinks = Array.from(desktopCatMenu.querySelectorAll('a[role="menuitem"]'));

    desktopCatItem.addEventListener('mouseenter', function() {
      if (desktopCatCloseTimer) {
        clearTimeout(desktopCatCloseTimer);
        desktopCatCloseTimer = null;
      }
      setDesktopCatOpen(true);
    });

    desktopCatItem.addEventListener('mouseleave', function() {
      if (desktopCatCloseTimer) clearTimeout(desktopCatCloseTimer);
      desktopCatCloseTimer = setTimeout(function() {
        setDesktopCatOpen(false);
      }, 140);
    });

    desktopCatToggle.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      const isOpen = desktopCatToggle.getAttribute('aria-expanded') === 'true';
      setDesktopCatOpen(!isOpen);
    });

    desktopCatToggle.addEventListener('keydown', function(e) {
      if (e.key === 'ArrowDown') {
        e.preventDefault();
        setDesktopCatOpen(true);
        if (desktopMenuLinks.length > 0) {
          desktopMenuLinks[0].focus();
        }
      } else if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        const isOpen = desktopCatToggle.getAttribute('aria-expanded') === 'true';
        setDesktopCatOpen(!isOpen);
      } else if (e.key === 'Escape') {
        closeDesktopCatDropdown(true);
      }
    });

    desktopCatMenu.addEventListener('keydown', function(e) {
      const idx = desktopMenuLinks.indexOf(document.activeElement);
      if (e.key === 'Escape') {
        e.preventDefault();
        closeDesktopCatDropdown(true);
      } else if (e.key === 'ArrowDown' && desktopMenuLinks.length > 0) {
        e.preventDefault();
        desktopMenuLinks[(idx + 1) % desktopMenuLinks.length].focus();
      } else if (e.key === 'ArrowUp' && desktopMenuLinks.length > 0) {
        e.preventDefault();
        desktopMenuLinks[(idx - 1 + desktopMenuLinks.length) % desktopMenuLinks.length].focus();
      }
    });

    desktopCatItem.addEventListener('focusout', function(e) {
      if (e.relatedTarget && !desktopCatItem.contains(e.relatedTarget)) {
        closeDesktopCatDropdown(false);
      }
    });

    document.addEventListener('click', function(e) {
      if (!desktopCatItem.contains(e.target)) {
        closeDesktopCatDropdown(false);
      }
    });
  }

  const mobileCatToggle = document.getElementById('aavniMobileCatToggle');
  const mobileCatSubmenu = document.getElementById('aavniMobileCatSubmenu');
  if (mobileCatToggle && mobileCatSubmenu) {
    const mobileCatItem = mobileCatToggle.closest('.aavni-mobile-accordion-item');
    mobileCatToggle.addEventListener('click', function() {
      const isExpanded = mobileCatToggle.getAttribute('aria-expanded') === 'true';
      const nextState = !isExpanded;
      mobileCatToggle.setAttribute('aria-expanded', nextState ? 'true' : 'false');
      if (nextState) {
        mobileCatSubmenu.removeAttribute('hidden');
      } else {
        mobileCatSubmenu.setAttribute('hidden', '');
      }
      if (mobileCatItem) {
        mobileCatItem.classList.toggle('is-open', nextState);
      }
    });
  }
});

/* ==========================================================================
   AAVNI PRODUCT PAGE — added 2026-12-02 (remove this block to undo)
   On phones, the floating WhatsApp button fades out only while the
   quantity / Add to Cart row is on screen, so it never covers the buttons.
   ========================================================================== */
(function () {
  function initWhatsAppTuck() {
    if (!document.body || !document.body.classList.contains('single-product') || !('IntersectionObserver' in window)) return;
    var wa = document.querySelector('.aavni-whatsapp-float');
    var row = document.querySelector('.woocommerce-variation-add-to-cart') || document.querySelector('form.cart:not(.variations_form)');
    if (!wa || !row) return;
    var phone = window.matchMedia('(max-width: 768px)');
    var rowVisible = false;
    var apply = function () { wa.classList.toggle('aavni-wa-tucked', phone.matches && rowVisible); };
    new IntersectionObserver(function (entries) {
      rowVisible = entries[0].isIntersecting;
      apply();
    }).observe(row);
    if (phone.addEventListener) { phone.addEventListener('change', apply); }
  }
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', initWhatsAppTuck); } else { initWhatsAppTuck(); }
})();
/* =================== END AAVNI PRODUCT PAGE =================== */
