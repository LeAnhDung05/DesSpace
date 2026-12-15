/* DeSpace child theme JS: qty steppers, Buy Now, AJAX shop filter, misc UI. */
jQuery(function ($) {
	"use strict";

	/* ---------------------------------------------------------------- unconfigured floating social buttons */
	$(document).on("click", "[data-despace-unconfigured-channel]", function () {
		var channel = $(this).attr("data-despace-unconfigured-channel") || "Social";
		var isEn = window.location.pathname.indexOf("/en/") === 0 || ((window.despaceData && despaceData.language) === "en");
		var msg = isEn
			? channel + " channel (project simulation) has no configured external URL yet."
			: "Kênh " + channel + " (mô phỏng đồ án) chưa cấu hình đường dẫn chính thức.";
		toast(msg);
	});

	/* ---------------------------------------------------------------- toast */
	function toast(msg) {
		var $t = $("#despace-toast");
		$t.text(msg).addClass("show");
		clearTimeout(window._fvToastTimer);
		window._fvToastTimer = setTimeout(function () { $t.removeClass("show"); }, 2600);
	}

	/* ------------------------------------------------ centralized cart & wishlist badge sync */
	function syncCartBadges(count, totalHtml) {
		if (typeof count !== "undefined" && count !== null) {
			var n = Math.max(0, parseInt(count, 10) || 0);
			$(".f-badge, .f-cart-count, .fv-cart-count, .ax-cart-badge").text(n);
			$(".f-cart-bnav-count").text(n).toggle(n > 0);
		}
		if (typeof totalHtml !== "undefined" && totalHtml !== null) {
			$(".f-cart-total").html(totalHtml);
		}
	}

	function syncWishlistBadges(count) {
		if (typeof count === "undefined" || count === null) return;
		var n = Math.max(0, parseInt(count, 10) || 0);
		$(".fv-wishlist-count").text(n).toggle(n > 0);
		$(".fv-wishlist-count-inline").text(n);
	}

	function isEnglishStore() {
		return Boolean(
			(window.despaceData && (despaceData.isEnglish || (despaceData.language && String(despaceData.language).indexOf("en") === 0))) ||
			window.location.pathname.indexOf("/en/") === 0
		);
	}

	function vndToUsd(vnd) {
		var rate = (window.despaceData && Number(despaceData.exchangeRate)) || 25000;
		var num = Math.max(0, parseFloat(vnd) || 0);
		if (num <= 0) return 0;
		return Math.max(1, Math.round(num / rate));
	}

	// Format pure $ in EN mode, pure ₫ in VI mode
	function formatStoreMoney(amountVnd) {
		var val = Math.max(0, Math.round(parseFloat(amountVnd) || 0));
		if (isEnglishStore()) {
			if (val <= 0) return "$0";
			return "$" + new Intl.NumberFormat("en-US").format(vndToUsd(val));
		}
		return new Intl.NumberFormat("vi-VN").format(val) + " ₫";
	}

	/* --------------------------------------------------------- homepage room edit */
	$(document).on("click", ".f-home-room-tab", function () {
		var $tab = $(this),
			$root = $tab.closest(".f-home-room-edit"),
			panelId = $tab.attr("aria-controls");

		$root.find(".f-home-room-tab").removeClass("is-active").attr({ "aria-selected": "false", tabindex: "-1" });
		$tab.addClass("is-active").attr({ "aria-selected": "true", tabindex: "0" });
		$root.find(".f-home-room-panel").prop("hidden", true);
		$root.find("#" + panelId).prop("hidden", false);
	});

	$(document).on("keydown", ".f-home-room-tab", function (e) {
		var keys = ["ArrowRight", "ArrowLeft", "Home", "End"];
		if (keys.indexOf(e.key) === -1) return;
		e.preventDefault();

		var $tabs = $(this).closest(".f-home-room-tabs").find(".f-home-room-tab"),
			index = $tabs.index(this),
			nextIndex = index;

		if (e.key === "ArrowRight") nextIndex = (index + 1) % $tabs.length;
		if (e.key === "ArrowLeft") nextIndex = (index - 1 + $tabs.length) % $tabs.length;
		if (e.key === "Home") nextIndex = 0;
		if (e.key === "End") nextIndex = $tabs.length - 1;
		$tabs.eq(nextIndex).trigger("focus").trigger("click");
	});

	/* ---------------------------------------------------------------- mobile nav drawer */
	var $mobileNav = $("#despace-mobile-nav");
	var $mobileBackdrop = $("#despace-mobile-backdrop");
	var $burgerBtn = $("#despace-burger");

	function openMobileNav() {
		$mobileNav.addClass("open").attr("aria-hidden", "false");
		$mobileBackdrop.addClass("open").attr("aria-hidden", "false");
		$burgerBtn.attr("aria-expanded", "true").addClass("is-active");
		$("body").addClass("is-menu-open");
		setTimeout(function () {
			$("#despace-mobile-close").trigger("focus");
		}, 60);
	}

	function closeMobileNav(restoreFocus) {
		if (!$mobileNav.hasClass("open")) return;
		$mobileNav.removeClass("open").attr("aria-hidden", "true");
		$mobileBackdrop.removeClass("open").attr("aria-hidden", "true");
		$burgerBtn.attr("aria-expanded", "false").removeClass("is-active");
		$("body").removeClass("is-menu-open");
		if (restoreFocus) {
			$burgerBtn.trigger("focus");
		}
	}

	$burgerBtn.on("click", function () {
		if ($mobileNav.hasClass("open")) {
			closeMobileNav(true);
		} else {
			openMobileNav();
		}
	});

	$(document).on("click", "#despace-mobile-close, #despace-mobile-backdrop", function () {
		closeMobileNav(true);
	});

	// Close mobile nav on escape key, outside click, or link click
	$(document).on("keydown", function (e) {
		if (e.key === "Escape" && $mobileNav.hasClass("open")) {
			closeMobileNav(true);
		}
	});

	$(document).on("click", function (e) {
		if ($mobileNav.hasClass("open")) {
			if (!$(e.target).closest("#despace-mobile-nav, #despace-burger").length) {
				closeMobileNav(false);
			}
		}
	});

	$mobileNav.on("click", "a", function () {
		closeMobileNav(false);
	});

	$(window).on("resize", function () {
		if (window.innerWidth > 1024 && $mobileNav.hasClass("open")) {
			closeMobileNav(false);
		}
	});

	/* ------------------------------------------------ desktop mega-menu hover intent */
	(function initMegaMenu() {
		var $megaItems = $(".fv-subnav-item--has-mega");
		if (!$megaItems.length) return;
		var openTimer = null;
		var closeTimer = null;
		var activeItem = null;

		function isDesktopHoverEnabled() {
			return window.innerWidth > 921 && (!window.matchMedia || window.matchMedia("(hover: hover) and (pointer: fine)").matches);
		}

		function closeAllMega() {
			clearTimeout(openTimer);
			clearTimeout(closeTimer);
			$megaItems.removeClass("is-mega-open").children(".fv-subnav-link").attr("aria-expanded", "false");
			activeItem = null;
		}

		function openMega($item) {
			if (!isDesktopHoverEnabled()) return;
			clearTimeout(closeTimer);
			$megaItems.not($item).removeClass("is-mega-open").children(".fv-subnav-link").attr("aria-expanded", "false");
			$item.addClass("is-mega-open").children(".fv-subnav-link").attr("aria-expanded", "true");
			activeItem = $item[0];
		}

		$megaItems.on("mouseenter", function () {
			if (!isDesktopHoverEnabled()) return;
			var $item = $(this);
			clearTimeout(closeTimer);
			clearTimeout(openTimer);
			if (activeItem === this) return;
			openTimer = setTimeout(function () {
				openMega($item);
			}, activeItem ? 60 : 110);
		});

		$megaItems.on("mouseleave", function () {
			clearTimeout(openTimer);
			clearTimeout(closeTimer);
			closeTimer = setTimeout(closeAllMega, 180);
		});

		$megaItems.on("focusin", function () {
			if (window.innerWidth > 921) {
				openMega($(this));
			}
		});

		$megaItems.on("focusout", function (e) {
			var self = this;
			setTimeout(function () {
				if (!self.contains(document.activeElement)) {
					$(self).removeClass("is-mega-open").children(".fv-subnav-link").attr("aria-expanded", "false");
					if (activeItem === self) activeItem = null;
				}
			}, 40);
		});

		$(document).on("keydown", function (e) {
			if (e.key === "Escape" && activeItem) {
				closeAllMega();
			}
		});

		$(document).on("click", function (e) {
			if (activeItem && !$(e.target).closest(".fv-subnav-item--has-mega").length) {
				closeAllMega();
			}
		});

		$(window).on("resize", function () {
			if (window.innerWidth <= 921 && activeItem) {
				closeAllMega();
			}
		});
	})();

	/* ---------------------------------------------- homepage lookbook + FAQ */
	function activateLookTab($root, index) {
		var $tabs = $root.find("[data-fv-look-tab]"),
			$panels = $root.find("[data-fv-look-panel]");
		if (!$tabs.length) return;
		index = (index + $tabs.length) % $tabs.length;
		$tabs.each(function (tabIndex) {
			var active = tabIndex === index;
			$(this).attr({ "aria-selected": active ? "true" : "false", tabindex: active ? "0" : "-1" });
		});
		$panels.each(function (panelIndex) {
			var active = panelIndex === index;
			$(this).prop("hidden", !active);
			if (!active) $(this).find("[data-fv-look-spot]").attr("aria-pressed", "false");
			if (!active) $(this).find("[data-fv-look-popover]").prop("hidden", true);
			if (!active) $(this).find("[data-fv-look-index]").removeClass("is-highlighted");
		});
	}

	$(document).on("mouseenter focusin", "[data-fv-look-panel] [data-fv-look-index]", function () {
		var $el = $(this),
			$panel = $el.closest("[data-fv-look-panel]"),
			idx = $el.attr("data-fv-look-index");
		$panel.find("[data-fv-look-index]").removeClass("is-highlighted");
		$panel.find('[data-fv-look-index="' + idx + '"]').addClass("is-highlighted");
	});

	$(document).on("mouseleave focusout", "[data-fv-look-panel] [data-fv-look-index]", function () {
		$(this).closest("[data-fv-look-panel]").find("[data-fv-look-index]").removeClass("is-highlighted");
	});

	$(document).on("click", "[data-fv-look-tab]", function () {
		var $tab = $(this),
			$root = $tab.closest("[data-fv-lookbook]");
		activateLookTab($root, $root.find("[data-fv-look-tab]").index(this));
	});

	$(document).on("keydown", "[data-fv-look-tab]", function (e) {
		var keys = ["ArrowRight", "ArrowLeft", "Home", "End"];
		if (keys.indexOf(e.key) === -1) return;
		e.preventDefault();
		var $root = $(this).closest("[data-fv-lookbook]"),
			$tabs = $root.find("[data-fv-look-tab]"),
			index = $tabs.index(this);
		if (e.key === "ArrowRight") index++;
		if (e.key === "ArrowLeft") index--;
		if (e.key === "Home") index = 0;
		if (e.key === "End") index = $tabs.length - 1;
		$tabs.eq((index + $tabs.length) % $tabs.length).trigger("focus").trigger("click");
	});

	$(document).on("click", "[data-fv-look-step]", function () {
		var $root = $(this).closest("[data-fv-lookbook]"),
			$tabs = $root.find("[data-fv-look-tab]"),
			current = $tabs.index($tabs.filter('[aria-selected="true"]')),
			next = current + parseInt($(this).attr("data-fv-look-step"), 10);
		activateLookTab($root, next);
		$tabs.eq((next + $tabs.length) % $tabs.length).trigger("focus");
	});

	$(document).on("click", "[data-fv-look-spot]", function () {
		var $button = $(this),
			$stage = $button.closest(".fv-look-stage"),
			$popover = $("#" + $button.attr("aria-controls")),
			willOpen = $popover.prop("hidden");
		$stage.find("[data-fv-look-spot]").attr("aria-pressed", "false");
		$stage.find("[data-fv-look-popover]").prop("hidden", true);
		if (willOpen) {
			$button.attr("aria-pressed", "true");
			$popover.prop("hidden", false);
		}
	});

	$(document).on("click", "[data-fv-faq-trigger]", function () {
		var $button = $(this),
			$section = $button.closest(".fv-faq"),
			wasOpen = $button.attr("aria-expanded") === "true";
		$section.find("[data-fv-faq-trigger]").each(function () {
			var $other = $(this),
				$answer = $("#" + $other.attr("aria-controls")),
				active = this === $button[0] ? !wasOpen : false;
			$other.attr("aria-expanded", active ? "true" : "false");
			$answer.prop("hidden", !active);
			$other.find(".fv-faq__toggle").text(active ? "−" : "+");
		});
	});

	/* ---------------------------------------------------------- storefront search */
	var $lastSearchTrigger = null;

	function openDeSpaceSearch(e) {
		if (e && e.preventDefault) e.preventDefault();
		if (this && this.nodeType === 1) {
			$lastSearchTrigger = $(this);
		}
		var $headerBar = $(".fv-header__bar");
		var $searchBar = $("#fv-header-search-bar");

		if ($headerBar.length && $searchBar.length) {
			$headerBar.addClass("is-search-active");
			$searchBar.attr("aria-hidden", "false");
			$("[data-despace-search-open]").attr("aria-expanded", "true");
			setTimeout(function () {
				$searchBar.find(".fv-search-bar__input").trigger("focus");
			}, 100);
			return;
		}

		var dialog = document.getElementById("despace-search-dialog");
		if (dialog) {
			if (!dialog.open && typeof dialog.showModal === "function") dialog.showModal();
			$(".fv-header").addClass("is-search-open");
			$("[data-despace-search-open]").attr("aria-expanded", "true");
			setTimeout(function () {
				$(dialog).find("input[type=search], .dgwt-wcas-search-input").first().trigger("focus");
			}, 80);
		} else {
			window.location.href = (window.despaceData && despaceData.shopUrl) || "/shop/";
		}
	}

	function closeDeSpaceSearch(restoreFocus) {
		var $headerBar = $(".fv-header__bar");
		var $searchBar = $("#fv-header-search-bar");
		var activeInside = $searchBar.length && $searchBar[0].contains(document.activeElement);
		if (activeInside && document.activeElement && typeof document.activeElement.blur === "function") {
			document.activeElement.blur();
		}
		$headerBar.removeClass("is-search-active");
		$searchBar.attr("aria-hidden", "true");
		$("[data-despace-search-open]").attr("aria-expanded", "false");
		$(".fv-header").removeClass("is-search-open");

		var dialog = document.getElementById("despace-search-dialog");
		if (dialog && dialog.open) dialog.close();

		if ((restoreFocus || activeInside) && $lastSearchTrigger && $lastSearchTrigger.length) {
			$lastSearchTrigger.trigger("focus");
		}
	}

	$(document).on("click", "#despace-bnav-search, [data-despace-search-open]", openDeSpaceSearch);
	$(document).on("click", "[data-despace-search-close]", function () {
		closeDeSpaceSearch(true);
	});

	// Close on Escape key
	$(document).on("keydown", function (e) {
		if (e.key === "Escape" && $(".fv-header__bar").hasClass("is-search-active")) {
			closeDeSpaceSearch(true);
		}
	});

	// Close search bar if clicking outside header bar
	$(document).on("click", function (e) {
		if ($(".fv-header__bar").hasClass("is-search-active")) {
			if (!$(e.target).closest(".fv-header__bar, #despace-bnav-search, [data-despace-search-open]").length) {
				closeDeSpaceSearch();
			}
		}
	});

	$("#despace-search-dialog").on("close cancel", function () {
		$(".fv-header").removeClass("is-search-open");
	});
	$("#despace-search-dialog").on("click", function (e) {
		if (e.target === this) closeDeSpaceSearch();
	});

	$("#dgwt-wcas-search-input-1, .dgwt-wcas-search-input").attr({
		placeholder: despaceData.strings.searchPlaceholder,
		"aria-label": despaceData.strings.searchPlaceholder
	});
	$(".dgwt-wcas-search-wrapp label.screen-reader-text").text(despaceData.strings.searchPlaceholder);
	$(".dgwt-wcas-search-submit").attr({
		"aria-label": despaceData.strings.searchButton,
		title: despaceData.strings.searchButton
	});

	/* ---------------------------------------------------------------- newsletter (honest guard if rendered) */
	$("#despace-newsletter").on("submit", function (e) {
		e.preventDefault();
		toast(despaceData.strings.newsletterSuccess);
	});

	/* ---------------------------------------------------------------- DeSpace Contact Form (AJAX + Validation) */
	$(document).on("submit", "#despace-contact-form, #despace-contact-form, .f-contact-form-ajax", function (e) {
		e.preventDefault();
		var $form = $(this);
		var $btn = $form.find('button[type="submit"]');
		var $status = $form.find("#despace-contact-status");
		if (!$status.length) {
			$status = $('<div class="ds-contact-status" role="status" aria-live="polite" style="margin-top:12px;padding:12px 16px;border-radius:6px;font-size:13px;line-height:1.6;"></div>');
			$form.append($status);
		}

		// Client validation
		var s = (window.despaceData && despaceData.strings) || {};
		var name = $.trim($form.find('input[name="contact_name"]').val() || "");
		var phone = $.trim($form.find('input[name="contact_phone"]').val() || "");
		var email = $.trim($form.find('input[name="contact_email"]').val() || "");
		var message = $.trim($form.find('textarea[name="contact_message"]').val() || "");

		if (name.length < 2) {
			$status.css({ display: "block", background: "#fdf2f2", color: "#991b1b", border: "1px solid #f87171" })
				.text(s.contactNameErr || "Vui lòng nhập họ và tên (tối thiểu 2 ký tự).");
			$form.find('input[name="contact_name"]').focus();
			return;
		}

		var digits = phone.replace(/\D/g, "");
		if (digits.length < 9 || digits.length > 12) {
			$status.css({ display: "block", background: "#fdf2f2", color: "#991b1b", border: "1px solid #f87171" })
				.text(s.contactPhoneErr || "Vui lòng nhập số điện thoại hợp lệ (9 – 11 chữ số).");
			$form.find('input[name="contact_phone"]').focus();
			return;
		}

		if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
			$status.css({ display: "block", background: "#fdf2f2", color: "#991b1b", border: "1px solid #f87171" })
				.text(s.contactEmailErr || "Địa chỉ email không đúng định dạng.");
			$form.find('input[name="contact_email"]').focus();
			return;
		}

		if (message.length < 3) {
			$status.css({ display: "block", background: "#fdf2f2", color: "#991b1b", border: "1px solid #f87171" })
				.text(s.contactMsgErr || "Vui lòng nhập lời nhắn hoặc ghi chú yêu cầu tư vấn.");
			$form.find('textarea[name="contact_message"]').focus();
			return;
		}

		// Prepare FormData
		var formData = new FormData(this);
		if (!formData.get("action")) {
			formData.append("action", "despace_contact_submit");
		}
		if (!formData.get("nonce") && window.despaceData && despaceData.contactNonce) {
			formData.append("nonce", despaceData.contactNonce);
		}

		$btn.prop("disabled", true).addClass("is-loading");
		var originalBtnText = $btn.find(".btn-text").length ? $btn.find(".btn-text").text() : $btn.text();
		var sendingText = s.contactSending || "Đang gửi thông tin…";
		if ($btn.find(".btn-text").length) {
			$btn.find(".btn-text").text(sendingText);
		} else {
			$btn.text(sendingText);
		}

		$status.css({ display: "block", background: "#f3f4f6", color: "#374151", border: "1px solid #d1d5db" })
			.text(s.contactSendingMsg || "Đang gửi thông tin yêu cầu tư vấn…");

		var ajaxUrl = (window.despaceData && despaceData.ajaxUrl) || (window.despaceData && despaceData.ajaxUrl) || "/wp-admin/admin-ajax.php";

		$.ajax({
			url: ajaxUrl,
			type: "POST",
			data: formData,
			processData: false,
			contentType: false,
			dataType: "json",
			success: function (res) {
				$btn.prop("disabled", false).removeClass("is-loading");
				if ($btn.find(".btn-text").length) {
					$btn.find(".btn-text").text(originalBtnText);
				} else {
					$btn.text(originalBtnText);
				}

				if (res && res.success) {
					$status.css({ display: "block", background: "#ecfdf5", color: "#065f46", border: "1px solid #6ee7b7" })
						.html("<strong>✦ " + escapeHtml(res.data && res.data.message ? res.data.message : (s.contactSuccess || "Đăng ký thành công!")) + "</strong>");
					$form[0].reset();
				} else {
					var errMsg = (res && res.data && res.data.message) ? res.data.message : (s.contactFail || "Đã có lỗi xảy ra. Vui lòng thử lại sau.");
					$status.css({ display: "block", background: "#fdf2f2", color: "#991b1b", border: "1px solid #f87171" })
						.text(errMsg);
				}
			},
			error: function (xhr) {
				$btn.prop("disabled", false).removeClass("is-loading");
				if ($btn.find(".btn-text").length) {
					$btn.find(".btn-text").text(originalBtnText);
				} else {
					$btn.text(originalBtnText);
				}

				var err = s.contactNetErr || "Không thể kết nối đến máy chủ. Vui lòng kiểm tra lại kết nối mạng hoặc liên hệ qua hotline.";
				if (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) {
					err = xhr.responseJSON.data.message;
				}
				$status.css({ display: "block", background: "#fdf2f2", color: "#991b1b", border: "1px solid #f87171" })
					.text(err);
			}
		});
	});

	/* ---------------------------------------------------------------- quantity stepper (single product) */
	$(document).on("click", ".f-qty-plus, .f-qty-minus", function () {
		var $input = $(this).closest("form").find("input.qty");
		if (!$input.length) $input = $(this).siblings("input.qty");
		var step = parseFloat($input.attr("step")) || 1,
			min = parseFloat($input.attr("min")) || 0,
			max = parseFloat($input.attr("max")),
			val = parseFloat($input.val()) || 0,
			next = $(this).hasClass("f-qty-plus") ? val + step : val - step;

		if (isNaN(next)) next = min;
		if (!isNaN(min) && next < min) next = min;
		if (!isNaN(max) && next > max) next = max;
		$input.val(next).trigger("change");
	});

	/* ---------------------------------------------------------------- Buy Now */
	$(document).on("click", "#despace-buy-now", function (e) {
		e.preventDefault();
		var $form = $("form.cart"),
			$btn = $(this);
		if (!$form.length) return;
		$btn.prop("disabled", true).text(despaceData.strings.adding);

		var data = $form.serializeArray();
		var pid = $form.find('button[name="add-to-cart"]').val() || $form.attr("data-product_id") || "";
		if (pid) data.push({ name: "add-to-cart", value: pid });
		data.push({ name: "action", value: "despace_buy_now" });
		data.push({ name: "language", value: despaceData.language });
		data.push({ name: "nonce", value: despaceData.nonce });

		$.post(despaceData.ajaxUrl, $.param(data)).done(function (res) {
			$btn.prop("disabled", false).text(despaceData.strings.buyNow);
			if (res && res.success) {
				window.location.href = despaceData.checkoutUrl;
			} else {
				toast((res && res.data) || despaceData.strings.couldNotAdd);
			}
		}).fail(function () {
			$btn.prop("disabled", false).text(despaceData.strings.buyNow);
			toast(despaceData.strings.connectionError);
		});
	});

	/* ---------------------------------------------------------------- AJAX shop filter */
	var filterTimer = null,
		filterXhr = null,
		fetching = false,
		currentPage = 1,
		baseCat = (window.despaceData && despaceData.baseCat) || "",
		$results = $("#despace-shop-results"),
		$count = $("#despace-result-count");

	function collectFilters() {
		var f = {
			action: "despace_filter",
			nonce: despaceData.nonce,
			category: [],
			brand: [],
			color: [],
			size: [],
			size_bucket: [],
			material: [],
			material_group: [],
			room: [],
			badge: [],
			availability: []
		};
		f.language = despaceData.language;
		if (baseCat) f.base = baseCat;

		$("#despace-filter-form input[type=checkbox]:checked").each(function () {
			var name = $(this).attr("name");
			if (name === "has_3d") {
				f.has_3d = $(this).val();
			} else if (name === "has_ar") {
				f.has_ar = $(this).val();
			} else if (name === "collection") {
				f.collection = $(this).val();
			} else if (f[name]) {
				f[name].push($(this).val());
			}
		});
		var rate = Number($(".ds-price-box").attr("data-rate")) || 25000;
		var min = $("#f-price-min").val(), max = $("#f-price-max").val();
		if (min !== "" && !isNaN(min)) f.price_min = isEnglishStore() ? Math.round(Number(min) * rate) : min;
		if (max !== "" && !isNaN(max)) f.price_max = isEnglishStore() ? Math.round(Number(max) * rate) : max;

		var $ordering = $("select.orderby").first();
		if ($ordering.length) f.orderby = $ordering.val();

		var urlParams = new URLSearchParams(window.location.search);
		var searchKw = urlParams.get("s") || urlParams.get("q");
		if (searchKw) f.s = searchKw;
		if (urlParams.get("on_sale") === "1" && f.availability.indexOf("onsale") === -1) {
			f.availability.push("onsale");
		}

		return f;
	}

	function escapeHtml(str) {
		return String(str == null ? "" : str)
			.replace(/&/g, "&amp;")
			.replace(/</g, "&lt;")
			.replace(/>/g, "&gt;")
			.replace(/"/g, "&quot;")
			.replace(/'/g, "&#39;");
	}

	function updateActiveFilterTags() {
		var $bar = $("#despace-active-filters"),
			$list = $bar.find(".f-active-tags-list"),
			tags = [],
			count = 0;

		$("#despace-filter-form input[type=checkbox]:checked").each(function () {
			count++;
			var groupName = escapeHtml($(this).attr("name")),
				val = escapeHtml($(this).val()),
				label = $(this).data("name") ? escapeHtml($(this).data("name")) : escapeHtml($(this).parent().text().trim().replace(/\(\d+\)$/, "").trim());
			var capGroup = despaceData.strings.filterGroups[groupName] || groupName;
			tags.push('<button type="button" class="f-active-tag" data-filter-type="checkbox" data-name="' + groupName + '" data-val="' + val + '">' +
				'<span class="f-active-tag-group">' + capGroup + ':</span> ' +
				'<span class="f-active-tag-val">' + label + '</span>' +
				'<span class="f-active-tag-x">&times;</span>' +
				'</button>');
		});

		var min = $("#f-price-min").val(), max = $("#f-price-max").val();
		if ((min !== "" && !isNaN(min)) || (max !== "" && !isNaN(max))) {
			count++;
			var currSym = (window.despaceData && despaceData.currencySymbol) || "₫";
			var $priceBox = $(".ds-price-box");
			var minBound = Number($priceBox.attr("data-min-bound")) || (window.despaceData && despaceData.priceBounds && Number(despaceData.priceBounds.min)) || 0;
			var maxBound = Number($priceBox.attr("data-max-bound")) || (window.despaceData && despaceData.priceBounds && Number(despaceData.priceBounds.max)) || 0;
			var dispMin = isEnglishStore()
				? ("$" + new Intl.NumberFormat("en-US").format((min !== "" && !isNaN(min)) ? Math.round(Number(min)) : vndToUsd(minBound)))
				: (((min !== "" && !isNaN(min)) ? Number(min) : minBound).toLocaleString("vi-VN") + " " + currSym);
			var dispMax = isEnglishStore()
				? ("$" + new Intl.NumberFormat("en-US").format((max !== "" && !isNaN(max)) ? Math.round(Number(max)) : vndToUsd(maxBound)))
				: ((max !== "" && !isNaN(max)) ? Number(max).toLocaleString("vi-VN") + " " + currSym : (maxBound > 0 ? maxBound.toLocaleString("vi-VN") + " " + currSym : "∞"));
			var priceLabel = dispMin + " – " + dispMax;
			tags.push('<button type="button" class="f-active-tag" data-filter-type="price">' +
				'<span class="f-active-tag-group">' + escapeHtml(despaceData.strings.priceLabel) + ':</span> ' +
				'<span class="f-active-tag-val">' + escapeHtml(priceLabel) + '</span>' +
				'<span class="f-active-tag-x">&times;</span>' +
				'</button>');
		}

		var urlParams = new URLSearchParams(window.location.search);
		var searchKw = urlParams.get("s") || urlParams.get("q");
		if (searchKw) {
			count++;
			var searchLabel = escapeHtml(searchKw);
			tags.push('<button type="button" class="f-active-tag" data-filter-type="search">' +
				'<span class="f-active-tag-group">' + escapeHtml((despaceData.strings && despaceData.strings.searchLabel) || "Tìm kiếm") + ':</span> ' +
				'<span class="f-active-tag-val">"' + searchLabel + '"</span>' +
				'<span class="f-active-tag-x">&times;</span>' +
				'</button>');
		}

		if (count > 0) {
			$list.html(tags.join(""));
			$bar.css("display", "inline-flex");
			$("#despace-filter-badge").text(count).show();
		} else {
			$list.empty();
			$bar.hide();
			$("#despace-filter-badge").text("0").hide();
		}
	}

	function syncSwatchSelectedNote() {
		var $note = $("#ds-swatch-selected-note");
		if (!$note.length) return;
		var names = [];
		$('#despace-filter-form input[name="color"]:checked').each(function () {
			var nm = $(this).data("name");
			if (nm) names.push(nm);
		});
		if (names.length) {
			$note.text(names.join(", ")).prop("hidden", false);
		} else {
			$note.text("").prop("hidden", true);
		}
	}

	function syncCategoryPillsFromSidebar() {
		var $pills = $(".ds-cat-pill[data-ds-cat-pill]");
		if (!$pills.length) return;
		var checked = [];
		$('#despace-filter-form input[name="category"]:checked').each(function () {
			checked.push(String($(this).val()));
		});
		$pills.removeClass("is-active").removeAttr("aria-current");
		if (checked.length === 0 && !baseCat) {
			$pills.filter('[data-ds-cat-pill=""]').addClass("is-active").attr("aria-current", "page");
		} else if (checked.length === 1) {
			$pills.filter('[data-ds-cat-pill="' + checked[0] + '"]').addClass("is-active").attr("aria-current", "page");
		} else if (checked.length === 0 && baseCat) {
			$pills.filter('[data-ds-cat-pill="' + baseCat + '"]').addClass("is-active").attr("aria-current", "page");
		}
	}

	function syncPriceRangeUI(fromInputs) {
		var $box = $(".ds-price-box");
		if (!$box.length) return;
		var minBound = Number($box.attr("data-min-bound")) || 0;
		var maxBound = Number($box.attr("data-max-bound")) || 5000000;
		var rate = Number($box.attr("data-rate")) || 25000;
		var $rMin = $("#f-price-range-min");
		var $rMax = $("#f-price-range-max");
		var $iMin = $("#f-price-min");
		var $iMax = $("#f-price-max");
		var vMin, vMax;

		if (fromInputs) {
			var rawMin = $iMin.val() !== "" && !isNaN($iMin.val()) ? (isEnglishStore() ? Number($iMin.val()) * rate : Number($iMin.val())) : minBound;
			var rawMax = $iMax.val() !== "" && !isNaN($iMax.val()) ? (isEnglishStore() ? Number($iMax.val()) * rate : Number($iMax.val())) : maxBound;
			vMin = Math.max(minBound, Math.min(maxBound, rawMin));
			vMax = Math.max(minBound, Math.min(maxBound, rawMax));
			if (vMin > vMax) { var tmp = vMin; vMin = vMax; vMax = tmp; }
			$rMin.val(vMin);
			$rMax.val(vMax);
		} else {
			vMin = Number($rMin.val());
			vMax = Number($rMax.val());
			if (vMin > vMax) {
				var t = vMin; vMin = vMax; vMax = t;
			}
		}

		var span = Math.max(1, maxBound - minBound);
		var leftPct = ((vMin - minBound) / span) * 100;
		var rightPct = ((vMax - minBound) / span) * 100;
		$("#ds-price-range-fill").css({ left: leftPct + "%", width: Math.max(0, rightPct - leftPct) + "%" });

		$("#f-price-min-val").text(formatStoreMoney(vMin));
		$("#f-price-max-val").text(formatStoreMoney(vMax));
	}

	function applyGridCols(cols) {
		cols = (cols == "2") ? "2" : "3";
		try { localStorage.setItem("despace_grid_cols", cols); } catch (e) { }
		$(".f-grid-btn").each(function () {
			$(this).toggleClass("is-active", String($(this).data("cols")) === cols);
		});
		var $grid = $results.find("ul.f-products");
		$grid.removeClass("columns-2 columns-3 columns-4").addClass("columns-" + cols);
	}

	$(document).on("click", ".f-grid-btn", function () {
		applyGridCols($(this).data("cols"));
	});

	// Category pill bar AJAX selection (keeps SEO href for no-JS / middle-click)
	$(document).on("click", ".ds-cat-pill[data-ds-cat-pill]", function (e) {
		if (e.metaKey || e.ctrlKey || e.shiftKey || e.which === 2) return;
		if (!$("#despace-filter-form").length) return;
		var slug = String($(this).attr("data-ds-cat-pill") || "");
		// If currently on a taxonomy archive and clicking "All" or another category, navigate cleanly to canonical URL
		if (baseCat && slug !== baseCat) {
			return;
		}
		e.preventDefault();
		$('#despace-filter-form input[name="category"]').prop("checked", false);
		if (slug) {
			$('#despace-filter-form input[name="category"][value="' + slug + '"]').prop("checked", true);
		}
		syncCategoryPillsFromSidebar();
		runFilter(false);
	});

	// Expand/collapse extra wood swatches
	$(document).on("click", "#ds-swatch-toggle-more", function () {
		var $btn = $(this);
		var expanded = $btn.attr("aria-expanded") === "true";
		$btn.attr("aria-expanded", expanded ? "false" : "true").text(expanded ? "+" : "−");
		$("#ds-color-swatch-grid .is-extra-swatch").prop("hidden", expanded);
	});

	// Dual-thumb price range slider handlers
	$(document).on("input", "#f-price-range-min, #f-price-range-max", function () {
		var vMin = Number($("#f-price-range-min").val());
		var vMax = Number($("#f-price-range-max").val());
		if (vMin > vMax) {
			if (this.id === "f-price-range-min") {
				vMin = vMax;
				$("#f-price-range-min").val(vMin);
			} else {
				vMax = vMin;
				$("#f-price-range-max").val(vMax);
			}
		}
		var $box = $(".ds-price-box");
		var minBound = Number($box.attr("data-min-bound")) || 0;
		var maxBound = Number($box.attr("data-max-bound")) || 5000000;
		$("#f-price-min").val(vMin > minBound ? (isEnglishStore() ? vndToUsd(vMin) : vMin) : "");
		$("#f-price-max").val(vMax < maxBound ? (isEnglishStore() ? vndToUsd(vMax) : vMax) : "");
		syncPriceRangeUI(false);
		clearTimeout(filterTimer);
		filterTimer = setTimeout(function () { runFilter(false); }, 320);
	});

	function runFilter(append, skipHistory) {
		if (filterXhr && filterXhr.readyState !== 4) {
			if (append) return;
			filterXhr.abort();
		}
		fetching = true;
		currentPage = append ? currentPage : 1;

		var data = collectFilters();
		if (append) data.paged = currentPage;

		updateActiveFilterTags();
		syncSwatchSelectedNote();
		syncCategoryPillsFromSidebar();
		$results.addClass("is-busy").attr("aria-busy", "true");

		var currentCols = "3";
		try {
			var storedCols = localStorage.getItem("despace_grid_cols");
			currentCols = (storedCols === "2") ? "2" : "3";
		} catch (e) { }

		var skCols = currentCols;
		var colClass = "columns-" + skCols;

		if (!append) {
			var skHtml = window.DeSpaceSkeleton
				? window.DeSpaceSkeleton.renderProductGrid({ count: 8, cols: skCols })
				: (function () {
					var html = '<ul class="f-products ' + colClass + ' f-skeleton-grid" aria-busy="true">';
					for (var i = 0; i < 8; i++) {
						html += '<li class="f-skeleton-card"><div class="f-sk-media f-shimmer"></div><div class="f-sk-body"><div class="f-sk-cat f-shimmer"></div><div class="f-sk-title f-shimmer"></div><div class="f-sk-price f-shimmer"></div></div></li>';
					}
					return html + '</ul>';
				})();
			$results.html(skHtml);
		} else {
			var $existingListSk = $results.find("ul.f-products").first();
			if ($existingListSk.length && window.DeSpaceSkeleton) {
				$existingListSk.append(window.DeSpaceSkeleton.renderProductItems(4, "ds-sk-append-item"));
			}
			$("#despace-load-more").prop("disabled", true).text((despaceData.strings && despaceData.strings.loadingMore) || "Loading…");
		}

		function renderFilterError() {
			$results.find(".ds-sk-append-item").remove();
			var errTitle = (despaceData.strings && despaceData.strings.filterErrorTitle) || "Unable to load products";
			var errDesc = (despaceData.strings && despaceData.strings.filterErrorDesc) || "A network error occurred. Please try again.";
			var retryLbl = (despaceData.strings && despaceData.strings.filterRetry) || "Try again";
			if (!append) {
				$results.html(
					'<div class="f-no-results f-filter-error" role="alert">' +
					'<div class="f-no-results-icon" aria-hidden="true"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg></div>' +
					'<h3 class="f-no-results-title">' + escapeHtml(errTitle) + '</h3>' +
					'<p class="f-no-results-desc">' + escapeHtml(errDesc) + '</p>' +
					'<button type="button" class="f-btn f-btn--primary" id="despace-filter-retry">' + escapeHtml(retryLbl) + '</button>' +
					'</div>'
				);
			} else {
				currentPage = Math.max(1, currentPage - 1);
				$("#despace-load-more").prop("disabled", false).text(despaceData.strings.loadMore);
				toast(errDesc);
			}
		}

		var xhr = $.post(despaceData.ajaxUrl, $.param(data));
		filterXhr = xhr;
		xhr.done(function (res) {
			if (xhr !== filterXhr) return;
			if (!res || !res.success || !res.data) {
				renderFilterError();
				return;
			}
			if (!append) {
				$results.html(res.data.grid);
				$results.find(".f-products").addClass("ds-sk-reveal");
			} else {
				var $existingList = $results.find("ul.f-products").first();
				$existingList.find(".ds-sk-append-item").remove();
				var $incoming = $(res.data.grid).find("> li");
				if ($existingList.length && $incoming.length) {
					var existingIds = {};
					$existingList.find("> li").each(function () {
						var m = (this.className || "").match(/\bpost-(\d+)\b/);
						if (m) existingIds[m[1]] = true;
					});
					$incoming.each(function () {
						var m = (this.className || "").match(/\bpost-(\d+)\b/);
						if (!m || !existingIds[m[1]]) {
							$(this).addClass("ds-sk-reveal");
							$existingList.append(this);
							if (m) existingIds[m[1]] = true;
						}
					});
				} else {
					$results.html(res.data.grid);
				}
			}
			if (window.DeSpaceSkeleton) {
				window.DeSpaceSkeleton.hydrateMedia($results[0]);
				if (res.data.text) window.DeSpaceSkeleton.announce(res.data.text);
			}
			$("#despace-load-more").parent().remove();
			$("#despace-load-more").remove();
			if (res.data.more && res.data.next) {
				currentPage = res.data.next - 1;
				$results.append('<div class="f-load-more-wrap" style="text-align:center;padding:34px 0 8px"><button type="button" class="f-btn f-btn--ghost" id="despace-load-more">' + despaceData.strings.loadMore + '</button></div>');
			}
			$count.html("<strong>" + escapeHtml(String(res.data.found != null ? res.data.found : 0)) + "</strong> " + escapeHtml((despaceData.language && despaceData.language.indexOf("en") === 0) ? "products" : "sản phẩm"));

			// preserve grid columns selection on dynamic content
			applyGridCols(currentCols);

			// sync URL (shareable filter state with pushState for back/forward navigation)
			var params = {};
			$.each(collectFilters(), function (k, v) {
				if (typeof v === "object" && v.length) params[k] = v.join(",");
				else if (k.indexOf("price") === 0 && v !== "") params[k] = v;
				else if ((k === "has_3d" || k === "has_ar" || k === "collection") && v) params[k] = v;
				else if (k === "s" && v) params[k] = v;
				else if (k === "orderby" && v && v !== "menu_order") params[k] = v;
			});
			var qs = $.param(params);
			var targetUrl = window.location.pathname + (qs ? "?" + qs : "");
			if (window.location.search !== (qs ? "?" + qs : "")) {
				if (!skipHistory) {
					history.pushState({ despaceFilter: true }, "", targetUrl);
				} else {
					history.replaceState({ despaceFilter: true }, "", targetUrl);
				}
			}
		}).fail(function (jqXHR, textStatus) {
			if (textStatus === "abort" || xhr !== filterXhr) return;
			renderFilterError();
		}).always(function () {
			if (xhr === filterXhr) {
				filterXhr = null;
				fetching = false;
				$results.removeClass("is-busy").attr("aria-busy", "false");
			}
		});
	}

	// retry filter on network error
	$(document).on("click", "#despace-filter-retry", function () {
		runFilter(false, true);
	});

	// active tag click → remove specific filter
	$(document).on("click", ".f-active-tag", function (e) {
		e.preventDefault();
		var type = $(this).data("filter-type");
		if (type === "price") {
			$("#f-price-min, #f-price-max").val("");
			syncPriceRangeUI(true);
		} else if (type === "search") {
			var qs = new URLSearchParams(window.location.search);
			qs.delete("s");
			qs.delete("q");
			var newUrl = window.location.pathname + (qs.toString() ? "?" + qs.toString() : "");
			history.replaceState({ despaceFilter: true }, "", newUrl);
		} else {
			var name = String($(this).attr("data-name") || ""), val = String($(this).attr("data-val") || "");
			$("#despace-filter-form input[type=checkbox]").filter(function () {
				return $(this).attr("name") === name && String($(this).val()) === val;
			}).prop("checked", false);
			if (name === "availability" && val === "onsale") {
				var qsSale = new URLSearchParams(window.location.search);
				if (qsSale.has("on_sale")) {
					qsSale.delete("on_sale");
					history.replaceState({ despaceFilter: true }, "", window.location.pathname + (qsSale.toString() ? "?" + qsSale.toString() : ""));
				}
			}
		}
		runFilter(false);
	});

	// instant filtering on checkbox change, debounce for price typing
	$(document).on("change", "#despace-filter-form input[type=checkbox]", function () {
		runFilter(false);
	});
	$(document).on("input", "#f-price-min, #f-price-max", function () {
		syncPriceRangeUI(true);
		clearTimeout(filterTimer);
		filterTimer = setTimeout(function () { runFilter(false); }, 500);
	});
	$(document).on("submit", "#despace-filter-form", function (e) {
		e.preventDefault();
		clearTimeout(filterTimer);
		runFilter(false);
		if ($("#despace-filters").hasClass("open")) {
			closeFilterDrawer(true);
		}
	});
	$("#despace-filter-apply").on("click", function (e) {
		e.preventDefault();
		clearTimeout(filterTimer);
		runFilter(false);
		if ($("#despace-filters").hasClass("open")) {
			closeFilterDrawer(true);
		}
	});
	$(document).on("click", "#despace-filter-clear, #despace-filter-clear-top, #despace-clear-all-tags, #despace-no-results-reset", function () {
		if ($(this).is("a")) return;
		clearTimeout(filterTimer);
		var qs = new URLSearchParams(window.location.search);
		var $orderbySelect = $("select.orderby");
		var hadOrderby = $orderbySelect.length && $orderbySelect.val() && $orderbySelect.val() !== "menu_order";
		var hadFilters = $("#despace-filter-form input[type=checkbox]:checked").length > 0 ||
			$("#f-price-min").val() !== "" ||
			$("#f-price-max").val() !== "" ||
			hadOrderby ||
			qs.has("s") || qs.has("q") || qs.has("on_sale") || qs.has("orderby");
		$("#despace-filter-form input[type=checkbox]").prop("checked", false);
		$("#f-price-min, #f-price-max").val("");
		syncPriceRangeUI(true);
		syncSwatchSelectedNote();
		syncCategoryPillsFromSidebar();
		if ($orderbySelect.length) {
			$orderbySelect.val("menu_order");
		}
		if (qs.has("s") || qs.has("q") || qs.has("on_sale") || qs.has("orderby")) {
			qs.delete("s");
			qs.delete("q");
			qs.delete("on_sale");
			qs.delete("orderby");
			var newUrl = window.location.pathname + (qs.toString() ? "?" + qs.toString() : "");
			history.replaceState({ despaceFilter: true }, "", newUrl);
		}
		if (!hadFilters && baseCat && window.despaceData && despaceData.shopUrl) {
			window.location.href = despaceData.shopUrl;
			return;
		}
		runFilter(false);
	});

	// re-filter when the sort dropdown changes (AJAX only when JS is active; keeps native GET fallback when JS is disabled)
	if ($("#despace-filter-form").length) {
		$("form.woocommerce-ordering").off("change", "select.orderby");
	}
	$(document).on("submit", "form.woocommerce-ordering", function (e) {
		if ($("#despace-filter-form").length) {
			e.preventDefault();
			if (!filterXhr) runFilter(false);
		}
	});
	$(document).on("change", "select.orderby", function (e) {
		if ($("#despace-filter-form").length) {
			e.stopImmediatePropagation();
			runFilter(false);
		}
	});

	// load more
	$(document).on("click", "#despace-load-more", function () {
		currentPage += 1;
		runFilter(true);
	});

	// helper to restore filters from URL query parameters (safe against selector injection)
	function restoreFiltersFromUrl() {
		try {
			var qs = new URLSearchParams(window.location.search);
			$("#despace-filter-form input[type=checkbox]").prop("checked", false);
			$("#f-price-min, #f-price-max").val("");
			$.each(["category", "brand", "color", "size", "size_bucket", "material", "material_group", "room", "badge", "availability"], function (i, key) {
				var allowedSlugs = [];
				qs.getAll(key).forEach(function (v) {
					if (v) {
						v.split(",").forEach(function (s) {
							var trimmed = s.trim();
							if (trimmed) allowedSlugs.push(trimmed);
						});
					}
				});
				if (allowedSlugs.length) {
					$("#despace-filter-form input[type=checkbox]").filter(function () {
						return $(this).attr("name") === key && allowedSlugs.indexOf(String($(this).val())) !== -1;
					}).prop("checked", true);
				}
			});
			if (qs.get("has_3d")) {
				$("#despace-filter-form input[type=checkbox]").filter(function () {
					return $(this).attr("name") === "has_3d";
				}).prop("checked", true);
			}
			if (qs.get("has_ar")) {
				$("#despace-filter-form input[type=checkbox]").filter(function () {
					return $(this).attr("name") === "has_ar";
				}).prop("checked", true);
			}
			if (qs.get("collection")) {
				var colVal = qs.get("collection");
				$("#despace-filter-form input[type=checkbox]").filter(function () {
					return $(this).attr("name") === "collection" && String($(this).val()) === String(colVal);
				}).prop("checked", true);
			}
			if (qs.get("on_sale") === "1") {
				$("#despace-filter-form input[type=checkbox]").filter(function () {
					return $(this).attr("name") === "availability" && String($(this).val()) === "onsale";
				}).prop("checked", true);
			}
			if (qs.get("price_min") || qs.get("min_price")) $("#f-price-min").val(qs.get("price_min") || qs.get("min_price"));
			if (qs.get("price_max") || qs.get("max_price")) $("#f-price-max").val(qs.get("price_max") || qs.get("max_price"));
			if ($("select.orderby").length) {
				$("select.orderby").val(qs.get("orderby") || "menu_order");
			}
		} catch (err) {
			// Ignore malformed query string rather than aborting main.js initialization
		}
	}

	// Browser back/forward navigation support
	window.addEventListener("popstate", function (e) {
		if ($("#despace-filter-form").length) {
			restoreFiltersFromUrl();
			runFilter(false, true); // true = skipHistory
		}
	});

	// restore filters from URL on load
	if (window.location.search && $("#despace-filter-form").length) {
		restoreFiltersFromUrl();
	}

	// initial load state
	if ($("#despace-filter-form").length) {
		syncPriceRangeUI(true);
		syncSwatchSelectedNote();
		syncCategoryPillsFromSidebar();
		updateActiveFilterTags();
		try {
			var savedCols = localStorage.getItem("despace_grid_cols");
			if (savedCols === "2" || savedCols === "3") {
				applyGridCols(savedCols);
			} else {
				applyGridCols("3");
			}
		} catch (e) { }
	}

	/* ---------------------------------------------------------------- Native Editorial Quick View Modal */
	var qvXhr = null, qvProduct = null, qvReturnFocus = null;
	var $qvModal = $("#dsQuickViewModal");

	function closeQuickView() {
		if (!$qvModal.length) return;
		$qvModal.removeClass("is-open").attr("aria-hidden", "true");
		$("body").css("overflow", "");
		setTimeout(function () {
			if (!$qvModal.hasClass("is-open")) {
				$qvModal.prop("hidden", true);
			}
		}, 240);
		if (qvReturnFocus && typeof qvReturnFocus.focus === "function") {
			qvReturnFocus.focus();
		}
		qvReturnFocus = null;
	}

	function renderQuickViewData(d) {
		qvProduct = d;
		var qvS = (despaceData && despaceData.strings && despaceData.strings.qvStrings) || {};
		$("#dsQvCat").text((d.category || "").toUpperCase());
		$("#dsQvSku").text(d.sku || "");
		$("#dsQvTitle").text(d.name || "");
		$("#dsQvFullLink").attr("href", d.permalink || "#");

		if (d.badge) {
			$("#dsQvBadge").text(d.badge).prop("hidden", false);
		} else {
			$("#dsQvBadge").prop("hidden", true);
		}

		var imgs = Array.isArray(d.images) && d.images.length ? d.images : [];
		if (imgs.length) {
			$("#dsQvMainImg").attr("src", imgs[0].full).attr("alt", imgs[0].alt || d.name || "");
			var thumbsHtml = "";
			if (imgs.length > 1) {
				imgs.forEach(function (img, idx) {
					thumbsHtml += '<button type="button" class="ds-qv-thumb' + (idx === 0 ? ' is-active' : '') + '" data-full="' + escapeHtml(img.full) + '" aria-label="Image ' + (idx + 1) + '"><img src="' + escapeHtml(img.thumb) + '" alt="" /></button>';
				});
			}
			$("#dsQvThumbs").html(thumbsHtml);
		}

		if (d.review_count && Number(d.review_count) > 0) {
			var stars = Math.round(Number(d.rating) || 0);
			$("#dsQvStars").text("★".repeat(stars) + "☆".repeat(Math.max(0, 5 - stars)));
			$("#dsQvReviewCount").text("(" + d.review_count + " " + (qvS.reviews || "đánh giá") + ")");
			$("#dsQvRating").prop("hidden", false);
		} else {
			$("#dsQvRating").prop("hidden", true);
		}

		$("#dsQvPriceWrap").html(d.price_html || "");
		if (d.excerpt) {
			$("#dsQvExcerpt").text(d.excerpt).prop("hidden", false);
		} else {
			$("#dsQvExcerpt").prop("hidden", true);
		}

		var specsHtml = "";
		if (d.colors && d.colors.length) {
			specsHtml += '<div class="ds-qv-spec"><small>' + escapeHtml(qvS.color || "Màu sắc") + '</small><strong>' + escapeHtml(d.colors.join(", ")) + '</strong></div>';
		}
		if (d.dimensions) {
			specsHtml += '<div class="ds-qv-spec"><small>' + escapeHtml(qvS.dimensions || "Kích thước") + '</small><strong>' + escapeHtml(d.dimensions) + '</strong></div>';
		}
		if (d.material) {
			specsHtml += '<div class="ds-qv-spec"><small>' + escapeHtml(qvS.material || "Chất liệu") + '</small><strong>' + escapeHtml(d.material) + '</strong></div>';
		}
		if (d.room) {
			specsHtml += '<div class="ds-qv-spec"><small>' + escapeHtml(qvS.room || "Không gian") + '</small><strong>' + escapeHtml(d.room) + '</strong></div>';
		}
		$("#dsQvSpecs").html(specsHtml).prop("hidden", !specsHtml);

		$("#dsQvQtyInput").val(1).attr("max", d.max_qty || 99);
		var $addBtn = $("#dsQvAddBtn");
		if (d.in_stock && d.is_simple) {
			$addBtn.prop("disabled", false).data("product-id", d.id);
			$("#dsQvAddLabel").text(qvS.addToCart || "Thêm vào giỏ hàng");
		} else if (!d.in_stock) {
			$addBtn.prop("disabled", true);
			$("#dsQvAddLabel").text(qvS.outOfStock || "Hết hàng");
		} else {
			$addBtn.prop("disabled", false).data("product-id", 0).data("redirect", d.permalink);
			$("#dsQvAddLabel").text((despaceData.language && despaceData.language.indexOf("en") === 0) ? "Select Options" : "Chọn tùy chọn");
		}

		var $btn3d = $("#dsQv3dBtn");
		if (d.has_3d && d.glb_url) {
			$btn3d.prop("hidden", false).attr({
				"data-product-id": d.id,
				"data-product-name": d.name,
				"data-product-price": d.price_text || "",
				"data-product-regular-price": d.regular_text || "",
				"data-product-raw-price": d.raw_price || "",
				"data-product-image": imgs.length ? imgs[0].full : "",
				"data-product-dimensions": d.dimensions || "",
				"data-has-3d": "yes",
				"data-ar-enabled": d.ar_enabled ? "yes" : "no",
				"data-glb-url": d.glb_url,
				"data-usdz-url": d.usdz_url || "",
				"data-initial-tab": "3d"
			});
		} else {
			$btn3d.prop("hidden", true);
		}

		$("#dsQvLoading").prop("hidden", true);
		$("#dsQvBody").prop("hidden", false);
	}

	$(document).on("click", ".ds-open-quickview", function (e) {
		e.preventDefault();
		if (!$qvModal.length) return;
		var pid = $(this).attr("data-product-id") || $(this).attr("data-product_id");
		if (!pid) return;
		qvReturnFocus = this;

		$("#dsQvBody").prop("hidden", true);
		$("#dsQvLoading").prop("hidden", false);
		$qvModal.prop("hidden", false);
		$("body").css("overflow", "hidden");
		requestAnimationFrame(function () {
			$qvModal.addClass("is-open").attr("aria-hidden", "false");
		});

		if (qvXhr && qvXhr.readyState !== 4) qvXhr.abort();
		qvXhr = $.post(despaceData.ajaxUrl, {
			action: "despace_quick_view",
			nonce: despaceData.nonce,
			product_id: pid,
			language: despaceData.language
		}).done(function (res) {
			if (res && res.success && res.data) {
				renderQuickViewData(res.data);
			} else {
				closeQuickView();
				toast((despaceData.strings && despaceData.strings.qvStrings && despaceData.strings.qvStrings.loadError) || "Không thể tải sản phẩm.");
			}
		}).fail(function (xhr, status) {
			if (status === "abort") return;
			closeQuickView();
			toast(despaceData.strings.connectionError || "Lỗi kết nối.");
		});
	});

	$(document).on("click", "[data-ds-qv-close]", function () {
		closeQuickView();
	});

	$(document).on("keydown", function (e) {
		if (e.key === "Escape" && $qvModal.hasClass("is-open")) {
			closeQuickView();
		}
	});

	$(document).on("click", ".ds-qv-thumb", function () {
		var full = $(this).attr("data-full");
		if (full) {
			$("#dsQvMainImg").attr("src", full);
			$(".ds-qv-thumb").removeClass("is-active");
			$(this).addClass("is-active");
		}
	});

	$(document).on("click", ".ds-qv-qty-btn", function () {
		var delta = parseInt($(this).attr("data-ds-qv-qty"), 10) || 0;
		var $inp = $("#dsQvQtyInput");
		var cur = parseInt($inp.val(), 10) || 1;
		var max = parseInt($inp.attr("max"), 10) || 99;
		$inp.val(Math.max(1, Math.min(max, cur + delta)));
	});

	$(document).on("click", "#dsQvAddBtn", function () {
		var $btn = $(this);
		var redir = $btn.data("redirect");
		if (redir) {
			window.location.href = redir;
			return;
		}
		var pid = $btn.data("product-id");
		if (!pid) return;
		var qty = Math.max(1, parseInt($("#dsQvQtyInput").val(), 10) || 1);
		var qvS = (despaceData && despaceData.strings && despaceData.strings.qvStrings) || {};
		$btn.prop("disabled", true);
		$("#dsQvAddLabel").text(qvS.adding || "Đang thêm…");

		var wcAjax = (window.wc_add_to_cart_params && window.wc_add_to_cart_params.wc_ajax_url)
			? window.wc_add_to_cart_params.wc_ajax_url.replace("%%endpoint%%", "add_to_cart")
			: "/?wc-ajax=add_to_cart";

		$.post(wcAjax, { product_id: pid, quantity: qty }).done(function (res) {
			if (res && res.error && res.product_url) {
				window.location.href = res.product_url;
				return;
			}
			$("#dsQvAddLabel").text(qvS.added || "Đã thêm vào giỏ ✓");
			if (res && res.fragments) {
				$.each(res.fragments, function (key, value) {
					$(key).replaceWith(value);
				});
			}
			$(document.body).trigger("added_to_cart", [res && res.fragments, res && res.cart_hash, $btn]);
			$(document.body).trigger("wc_fragment_refresh");
			setTimeout(function () {
				$btn.prop("disabled", false);
				$("#dsQvAddLabel").text(qvS.addToCart || "Thêm vào giỏ hàng");
				closeQuickView();
			}, 650);
		}).fail(function () {
			$btn.prop("disabled", false);
			$("#dsQvAddLabel").text(qvS.addToCart || "Thêm vào giỏ hàng");
			toast(despaceData.strings.couldNotAdd || "Không thể thêm sản phẩm.");
		});
	});

	$(document).on("click", "#dsQv3dBtn", function () {
		var attrs = {};
		$.each(this.attributes, function () {
			if (this.name.indexOf("data-") === 0) attrs[this.name] = this.value;
		});
		closeQuickView();
		var $trigger = $('<button type="button" class="ax-open-3d-btn" style="display:none"></button>').attr(attrs).appendTo("body");
		setTimeout(function () {
			$trigger.trigger("click");
			setTimeout(function () { $trigger.remove(); }, 500);
		}, 180);
	});

	/* ---------------------------------------------------------------- filter toggle (mobile off-canvas) */
	function openFilterDrawer() {
		$("#despace-filters").addClass("open");
		$("#despace-filters-backdrop").addClass("open");
		$("#despace-filter-toggle").attr("aria-expanded", "true");
		$("body").addClass("f-filter-drawer-open");
		setTimeout(function () {
			$("#despace-filter-close").trigger("focus");
		}, 60);
	}
	function closeFilterDrawer(restoreFocus) {
		$("#despace-filters").removeClass("open");
		$("#despace-filters-backdrop").removeClass("open");
		$("#despace-filter-toggle").attr("aria-expanded", "false");
		$("body").removeClass("f-filter-drawer-open");
		if (restoreFocus) {
			$("#despace-filter-toggle").trigger("focus");
		}
	}
	$("#despace-filter-toggle").on("click", function () {
		if ($("#despace-filters").hasClass("open")) {
			closeFilterDrawer(true);
		} else {
			openFilterDrawer();
		}
	});
	$(document).on("click", "#despace-filter-close, #despace-filters-backdrop", function () {
		closeFilterDrawer(true);
	});
	$(document).on("keydown", function (e) {
		if (e.key === "Escape" && $("#despace-filters").hasClass("open")) {
			closeFilterDrawer(true);
		}
	});

	/* ---------------------------------------------------------------- variation swatches */
	var DESPACE_HEX = {
		// Dark Wenge
		"nau-wenge": "#362b24", "wenge": "#362b24", "nâu wenge": "#362b24",
		"nau-wenge-phoi-trang": "linear-gradient(135deg, #362b24 50%, #ffffff 50%)",
		"nau-milky-wenge": "#4a3b32", "milky-wenge": "#4a3b32", "nâu milky wenge": "#4a3b32",
		// Sonoma Oak
		"go-soi-sonoma": "#d2b591", "sonoma-oak": "#d2b591", "gỗ sồi sonoma": "#d2b591",
		"go-soi-sonoma-phoi-trang": "linear-gradient(135deg, #d2b591 50%, #ffffff 50%)",
		"sonoma-oak-white": "linear-gradient(135deg, #d2b591 50%, #ffffff 50%)",
		// Columbia Walnut
		"go-oc-cho-columbia": "#6f4e37", "columbia-walnut": "#6f4e37", "gỗ óc chó columbia": "#6f4e37",
		// Lome Cherry
		"go-anh-dao-lome-cherry": "#8d4a3b", "lome-cherry": "#8d4a3b", "gỗ anh đào lome cherry": "#8d4a3b",
		// Mocha Walnut
		"go-oc-cho-mocha": "#4d3324", "mocha-walnut": "#4d3324", "gỗ óc chó mocha": "#4d3324",
		// Lyon Walnut
		"go-oc-cho-lyon": "#5c4033", "lyon-walnut": "#5c4033", "gỗ óc chó lyon": "#5c4033",
		// Dark Walnut
		"nau-oc-cho-dam": "#3e2719", "dark-walnut": "#3e2719", "nâu óc chó đậm": "#3e2719",
		// Modern Oak
		"go-soi-hien-dai": "#c2a382", "go-soi-modern-oak": "#c2a382", "modern-oak": "#c2a382",
		// Giant Wood
		"van-go-soi-giant-wood": "#a67c52", "nau-tu-nhien-giant-wood": "#966f43", "giant-wood": "#a67c52",
		"go-soi-mat-ong-giant-wood": "#c99342", "honey-oak": "#c99342",
		// Rustic Oak
		"go-soi-rustic": "#b59a78", "rustic-oak": "#b59a78", "gỗ sồi rustic": "#b59a78",
		"go-soi-rustic-phoi-trang-mo": "linear-gradient(135deg, #b59a78 50%, #f4f4f4 50%)",
		"rustic-oak-white": "linear-gradient(135deg, #b59a78 50%, #f4f4f4 50%)",
		// Linear Wood
		"van-go-linear": "#bda17e", "linear": "#bda17e", "vân gỗ linear": "#bda17e",
		// Ice White
		"trang-tuyet-ice-white": "#ffffff", "ice-white": "#ffffff", "white": "#ffffff",
		// Yellow & Brown Two-tone
		"vang-pastel-phoi-nau-van-go": "linear-gradient(135deg, #f0d283 50%, #6f4e37 50%)",
		"yellow-brown": "linear-gradient(135deg, #f0d283 50%, #6f4e37 50%)",
		// Slate Gray
		"xam-da-slate": "#68717a", "slate": "#68717a", "gray": "#8a8d8f",
		// Standard
		black: "#2e2e2e", brown: "#7a4e31", walnut: "#583b28", beige: "#e4d5be", amber: "#d9822b", charcoal: "#343a40"
	};

	function enhanceSwatches() {
		$("form.variations_form").each(function () {
			var $form = $(this);
			if ($form.data("despace-swatches-init")) return;
			$form.data("despace-swatches-init", true);

			function updateAttributeLabels() {
				$form.find("table.variations tr").each(function () {
					var $row = $(this),
						$sel = $row.find("select"),
						val = $sel.val(),
						label = val ? ($sel.find('option[value="' + val + '"]').text().trim() || val) : "";
					var $lbl = $row.find("th.label label");
					var $valSpan = $lbl.find(".f-attr-selected-val");
					if (!$valSpan.length) {
						$valSpan = $('<span class="f-attr-selected-val"></span>');
						$lbl.append($valSpan);
					}
					if (label) {
						$valSpan.text(" : " + label).show();
					} else {
						$valSpan.text("").hide();
					}
				});
			}

			$form.find("table.variations select").each(function () {
				var $sel = $(this), attr = $sel.attr("name") || "";
				if (!attr.startsWith("attribute_")) return;
				var isColor = attr.indexOf("pa_color") !== -1;
				var $ui = $('<div class="f-swatch-ui" role="group"></div>')
					.attr("data-attr", attr)
					.attr("aria-label", attr.replace("attribute_", ""));
				$sel.find("option").each(function () {
					var val = $(this).val();
					if (!val) return;
					var label = $(this).text().trim();
					var $b;
					if (isColor) {
						$b = $('<button type="button" class="f-swatch-color-btn"></button>')
							.attr({ title: label, "data-value": val, "aria-label": label })
							.append($('<span class="f-color-dot"></span>').css("background", DESPACE_HEX[val.toLowerCase()] || "#ddd"));
					} else {
						$b = $('<button type="button" class="f-swatch-chip-btn"></button>')
							.attr({ "data-value": val, "aria-label": label })
							.text(label);
					}
					if ($sel.val() === val) $b.addClass("selected").attr("aria-pressed", "true");
					else $b.attr("aria-pressed", "false");
					$ui.append($b);
				});
				$sel.addClass("f-swatch-hidden").css({ position: "absolute", left: "-9999px", opacity: 0 }).after($ui);
			});

			updateAttributeLabels();

			// click → sync select → WooCommerce recalculates variation
			$form.on("click", ".f-swatch-ui button", function () {
				var $btn = $(this),
					attrName = $(this).closest(".f-swatch-ui").data("attr"),
					$sel = $form.find('select[name="' + attrName + '"]');
				var already = $btn.hasClass("selected");
				$form.find('.f-swatch-ui[data-attr="' + attrName + '"] button').removeClass("selected").attr("aria-pressed", "false");
				if (already) {
					$sel.val("").trigger("change");
				} else {
					$btn.addClass("selected").attr("aria-pressed", "true");
					$sel.val($btn.data("value")).trigger("change");
				}
				updateAttributeLabels();
			});

			// keep UI in sync when WooCommerce resets the form
			$form.on("reset_data", function () {
				$form.find("table.variations select").each(function () {
					var val = $(this).val();
					$form.find('.f-swatch-ui[data-attr="' + $(this).attr("name") + '"] button').each(function () {
						var isMatch = $(this).data("value") === val;
						$(this).toggleClass("selected", isMatch).attr("aria-pressed", isMatch ? "true" : "false");
					});
				});
				updateAttributeLabels();

				// Reset top single price back to default
				var $singlePrice = $("#despace-single-price");
				var defaultPrice = $singlePrice.data("default-price");
				if (defaultPrice) {
					$singlePrice.html(defaultPrice);
				}
				$("#despace-variation-summary").hide().empty();

				// Reset sticky bar
				var $stickyPrice = $("#despace-sticky-bar .f-sticky-price");
				if (defaultPrice && $stickyPrice.length) {
					$stickyPrice.html(defaultPrice);
				}
			});

			// variation image swap (theme-managed gallery) & price synchronization
			var $mainImg = $(".f-single-gallery .wp-post-image").first();
			var original = {
				src: $mainImg.attr("src"),
				srcset: $mainImg.attr("srcset") || "",
				full: $mainImg.attr("data-large_image") || ""
			};

			$form.on("found_variation", function (e, variation) {
				updateAttributeLabels();

				// 1. Image update
				if (variation && variation.image && variation.image.src) {
					$mainImg.attr({
						src: variation.image.src,
						srcset: variation.image.srcset || variation.image.src,
						"data-large_image": variation.image.full_src || variation.image.src
					});
				}

				// 2. UNIFIED PRICE SYNCHRONIZATION (Priority 1)
				var $singlePrice = $("#despace-single-price");
				if ($singlePrice.length && variation) {
					var priceHtml = variation.price_html || "";
					if (!priceHtml && typeof variation.display_price !== "undefined") {
						priceHtml = '<ins><span class="woocommerce-Price-amount amount">' + escapeHtml(formatStoreMoney(variation.display_price)) + "</span></ins>";
					}

					if (variation.display_regular_price && variation.display_regular_price > variation.display_price) {
						var diff = variation.display_regular_price - variation.display_price;
						if (priceHtml.indexOf("f-save-tag") === -1) {
							priceHtml += ' <span class="f-save-tag">' + escapeHtml(despaceData.strings.save) + ' ' + escapeHtml(formatStoreMoney(diff)) + "</span>";
						}
					}

					if (priceHtml) {
						$singlePrice.html(priceHtml);
						$("#despace-sticky-bar .f-sticky-price").html(priceHtml);
					}
				}

				// 3. Variation summary pill & stock indication
				var $summary = $("#despace-variation-summary");
				if ($summary.length && variation) {
					var parts = [];
					$form.find("table.variations select").each(function () {
						var v = $(this).val();
						if (v) {
							var t = $(this).find('option[value="' + v + '"]').text().trim() || v;
							parts.push(t);
						}
					});
					var attrsText = parts.join(" · ");
					var rawStock = variation.availability_html ? $(variation.availability_html).text().trim() : "";
					rawStock = rawStock.replace(/^availability:\s*/i, "").trim();
					var stockText = variation.is_in_stock ? (rawStock || despaceData.strings.inStock) : despaceData.strings.outOfStock;
					var isAvail = variation.is_in_stock;

					$summary.empty()
						.append($('<span class="f-summary-pill-selection"></span>').text(attrsText || despaceData.strings.selected))
						.append(
							$('<span class="f-summary-pill-stock"></span>')
								.addClass(isAvail ? "in-stock" : "out-of-stock")
								.text((isAvail ? "✓ " : "✕ ") + (stockText || despaceData.strings.inStock))
						)
						.fadeIn(200);

					$form.find(".reset_variations").each(function () {
						var $r = $(this);
						if (!$r.data("enhanced-icon")) {
							$r.data("enhanced-icon", true);
							var t = $r.text().trim();
							$r.empty().append('<span class="f-reset-icon" aria-hidden="true">↺</span> ').append(document.createTextNode(t || "Đặt lại"));
						}
					});
				}
			});

			$form.on("reset_image hide_variation", function () {
				$mainImg.attr({ src: original.src, srcset: original.srcset, "data-large_image": original.full });
				var $singlePrice = $("#despace-single-price");
				var defaultPrice = $singlePrice.data("default-price");
				if (defaultPrice) {
					$singlePrice.html(defaultPrice);
				}
				$("#despace-variation-summary").hide().empty();
			});
		});
	}
	enhanceSwatches();

	/* ---------------------------------------------------------------- Mini-Cart Drawer */
	var $drawer = $("#despace-cart-drawer"),
		$drawerOverlay = $("#despace-drawer-overlay"),
		$drawerContent = $("#despace-drawer-content");

	function openCartDrawer() {
		$drawer.addClass("is-open");
		$drawerOverlay.addClass("is-open");
		$("body").addClass("drawer-open");
	}

	function closeCartDrawer() {
		$drawer.removeClass("is-open");
		$drawerOverlay.removeClass("is-open");
		$("body").removeClass("drawer-open");
	}

	function refreshCartDrawer(openAfter) {
		var prevHtml = $drawerContent.html();
		$drawerContent.attr("aria-busy", "true");
		if (window.DeSpaceSkeleton) {
			var existingItems = $drawerContent.find(".f-drawer-item").length;
			$drawerContent.html(window.DeSpaceSkeleton.renderCartDrawer(Math.min(4, Math.max(2, existingItems || 3))));
		}
		if (openAfter) openCartDrawer();

		$.post(despaceData.ajaxUrl, { action: "despace_get_cart_drawer", nonce: despaceData.nonce, language: despaceData.language }).done(function (res) {
			if (res && res.success) {
				$drawerContent.html(res.data.html).addClass("ds-sk-reveal");
				if (window.DeSpaceSkeleton) window.DeSpaceSkeleton.hydrateMedia($drawerContent[0]);
				syncCartBadges(res.data.count, res.data.total);
			} else if (prevHtml) {
				$drawerContent.html(prevHtml);
			}
		}).fail(function () {
			if (prevHtml) $drawerContent.html(prevHtml);
		}).always(function () {
			$drawerContent.attr("aria-busy", "false");
		});
	}

	// Click header or bottom nav cart button: open drawer instead of redirecting if on other pages
	$(document).on("click", ".f-cart-btn, .f-bnav-cart-trigger", function (e) {
		var p = window.location.pathname;
		if (p.indexOf("/cart") !== -1 || p.indexOf("/checkout") !== -1 || p.indexOf("/gio-hang") !== -1 || p.indexOf("/thanh-toan") !== -1) {
			return true;
		}
		e.preventDefault();
		openCartDrawer();
		refreshCartDrawer(false);
	});

	// Close drawer
	$(document).on("click", "#despace-drawer-close, #despace-drawer-overlay", function () {
		closeCartDrawer();
	});
	$(document).keyup(function (e) {
		if (e.key === "Escape") closeCartDrawer();
	});

	// Drawer steppers
	$(document).on("click", ".f-drawer-plus, .f-drawer-minus", function () {
		var $btn = $(this),
			key = $btn.data("key"),
			$qtySpan = $btn.siblings(".f-drawer-qty"),
			current = parseInt($qtySpan.text(), 10) || 1,
			isPlus = $btn.hasClass("f-drawer-plus"),
			next = isPlus ? current + 1 : current - 1;

		$drawerContent.addClass("is-busy");
		$.post(despaceData.ajaxUrl, {
			action: "despace_update_drawer_qty",
			nonce: despaceData.nonce,
			language: despaceData.language,
			cart_key: key,
			quantity: next
		}).done(function (res) {
			if (res && res.success) {
				$drawerContent.html(res.data.html);
				syncCartBadges(res.data.count, res.data.total);
			}
		}).always(function () {
			$drawerContent.removeClass("is-busy");
		});
	});

	// Drawer remove item
	$(document).on("click", ".f-drawer-remove", function () {
		var key = $(this).data("key");
		$drawerContent.addClass("is-busy");
		$.post(despaceData.ajaxUrl, {
			action: "despace_remove_drawer_item",
			nonce: despaceData.nonce,
			language: despaceData.language,
			cart_key: key
		}).done(function (res) {
			if (res && res.success) {
				$drawerContent.html(res.data.html);
				syncCartBadges(res.data.count, res.data.total);
				toast(despaceData.strings.itemRemoved);
			}
		}).always(function () {
			$drawerContent.removeClass("is-busy");
		});
	});

	// When WooCommerce fires added_to_cart event (from AJAX card Add to Cart)
	$(document.body).on("added_to_cart", function (e, fragments, cart_hash, $button) {
		var title = $button && $button.closest(".f-card").find(".f-card-title").text().trim();
		toast(despaceData.strings.addedToCart.replace("{product}", title || despaceData.strings.genericItem));
		refreshCartDrawer(true);
	});

	/* ---------------------------------------------------------------- 1-Click Copy Coupon */
	$(document).on("click", ".f-copy-coupon", function (e) {
		e.preventDefault();
		var code = $(this).data("code") || $(this).text().trim();
		if (navigator.clipboard) {
			navigator.clipboard.writeText(code).then(function () {
				toast(despaceData.strings.copiedCode.replace("{code}", code));
			});
		} else {
			toast(despaceData.strings.useCode.replace("{code}", code));
		}
	});

	/* ---------------------------------------------------------------- Share Product */
	$(document).on("click", "#despace-share-product", function () {
		if (navigator.clipboard) {
			navigator.clipboard.writeText(window.location.href).then(function () {
				toast(despaceData.strings.productLinkCopied);
			});
		} else {
			toast(despaceData.strings.linkLabel + window.location.href);
		}
	});

	/* ---------------------------------------------------------------- Sticky Add to Cart (Single Product) */
	var $stickyBar = $("#despace-sticky-bar");
	if ($stickyBar.length) {
		var getMainBuy = function () {
			var $visible = $(".ax-buy-actions:visible, .f-variation-form:visible, form.cart:visible").first();
			if ($visible.length) return $visible;
			return $(".ax-buy-actions, .f-variation-form, form.cart").first();
		};

		var checkSticky = function () {
			if ($(window).scrollTop() < 450) {
				$stickyBar.removeClass("is-visible");
				return;
			}
			var $target = getMainBuy();
			if ($target.length && $target.is(":visible")) {
				var targetOffset = $target.offset();
				if (targetOffset && targetOffset.top > 0) {
					var triggerPos = targetOffset.top + $target.outerHeight() + 30;
					if ($(window).scrollTop() > triggerPos) {
						$stickyBar.addClass("is-visible");
						return;
					}
				}
			}
			$stickyBar.removeClass("is-visible");
		};

		$(window).on("scroll resize", checkSticky);
		setTimeout(checkSticky, 400);

		$(document).on("click", ".f-sticky-add-btn", function (e) {
			e.preventDefault();
			if ($("#axAddToCart").length) {
				$("#axAddToCart").trigger("click");
			} else {
				var $btn = $("form.cart .single_add_to_cart_button, .single_add_to_cart_button");
				if ($btn.length) {
					$btn.trigger("click");
				}
			}
		});

		$(document).on("click", ".f-sticky-scroll-btn", function (e) {
			e.preventDefault();
			var $target = getMainBuy();
			if ($target.length && $target.offset()) {
				$("html, body").animate({ scrollTop: $target.offset().top - 120 }, 350);
			} else {
				$("html, body").animate({ scrollTop: 0 }, 350);
			}
		});
	}

	/* ---------------------------------------------------------------- sync header cart with block cart pages */
	function watchBlockCart() {
		var $zone = $(".wp-block-woocommerce-cart, .wp-block-woocommerce-checkout");
		if (!$zone.length) return;

		function injectCheckoutBlocksPolicies() {
			var $checkoutBlock = $(".wp-block-woocommerce-checkout");
			if (!$checkoutBlock.length) return;

			var $terms = $checkoutBlock.find(".wc-block-checkout__terms");
			if (!$terms.length) return;

			// Check if already injected inside $terms
			if ($terms.find("#ds-block-policy-links").length) return;

			var pUrls = (window.despaceData && despaceData.policyUrls) || {};
			var pStrings = (window.despaceData && despaceData.policyStrings) || {};
			var isEn = window.location.pathname.indexOf("/en/") === 0 || ((window.despaceData && despaceData.language) === "en");

			var shipUrl = pUrls.shipping || (isEn ? "/en/chinh-sach-giao-hang/" : "/chinh-sach-giao-hang/");
			var retUrl = pUrls.returns || (isEn ? "/en/chinh-sach-doi-tra-bao-hanh/" : "/chinh-sach-doi-tra-bao-hanh/");

			var heading = pStrings.heading || (isEn ? "✦ Additional Customer Rights & Policies:" : "✦ Chính sách bổ trợ & Quyền lợi khách hàng DeSpace:");
			var shipText = pStrings.shipping || (isEn ? "Shipping & Installation Policy" : "Chính sách giao hàng & lắp đặt");
			var retText = pStrings.returns || (isEn ? "Returns & Warranty Policy" : "Chính sách đổi trả & bảo hành");
			var disclaimer = pStrings.disclaimer || (isEn ? "Note: Educational project simulation for DeSpace luxury furniture." : "Lưu ý: Nội dung quy chuẩn phục vụ đồ án học tập/thực nghiệm DeSpace.");

			// Only supplement missing Shipping & Returns; DO NOT duplicate Terms & Privacy already rendered by WooCommerce
			var hasTerms = $terms.find('a[href*="dieu-khoan-mua-ban"], a[href*="terms"]').length > 0;
			var hasPrivacy = $terms.find('a[href*="chinh-sach-bao-mat"], a[href*="privacy"]').length > 0;

			var extraLinks = [];
			extraLinks.push('<a href="' + shipUrl + '" target="_blank" rel="noopener" style="color: #9A6745; text-decoration: underline; font-weight: 500;">' + shipText + '</a>');
			extraLinks.push('<a href="' + retUrl + '" target="_blank" rel="noopener" style="color: #9A6745; text-decoration: underline; font-weight: 500;">' + retText + '</a>');

			if (!hasPrivacy && pUrls.privacy) {
				extraLinks.push('<a href="' + pUrls.privacy + '" target="_blank" rel="noopener" style="color: #9A6745; text-decoration: underline; font-weight: 500;">' + (pStrings.privacy || "Privacy Policy") + '</a>');
			}
			if (!hasTerms && pUrls.terms) {
				extraLinks.push('<a href="' + pUrls.terms + '" target="_blank" rel="noopener" style="color: #9A6745; text-decoration: underline; font-weight: 500;">' + (pStrings.terms || "Terms of Sale") + '</a>');
			}

			var noticeHtml = '<div id="ds-block-policy-links" class="ds-checkout-blocks-policy-links" style="margin-top: 14px; padding: 12px 16px; background: #FAF7F2; border: 1px solid #E7E0D7; border-radius: 6px; font-size: 13px; line-height: 1.6; color: #69645D;">' +
				'<span style="display:block; font-weight: 600; color: #1c1917; margin-bottom: 4px;">' + heading + '</span>' +
				extraLinks.join(' • ') +
				'<div style="margin-top: 6px; font-size: 12px; color: #8c827a; font-style: italic;">' + disclaimer + '</div>' +
				'</div>';

			$terms.append(noticeHtml);
		}

		var timer = null, lastHtml = "";
		function refreshCartHeader() {
			$.post(despaceData.ajaxUrl, { action: "despace_cart_state", nonce: despaceData.nonce, language: despaceData.language }).done(function (res) {
				if (res && res.success && res.data.html && res.data.html !== lastHtml) {
					lastHtml = res.data.html;
					$(".f-cart-js").replaceWith(lastHtml);
				}
			});
		}
		refreshCartHeader();
		injectCheckoutBlocksPolicies();

		var observer = new MutationObserver(function () {
			clearTimeout(timer);
			timer = setTimeout(refreshCartHeader, 400);
			polishEmptyCartBlock();
			injectCheckoutBlocksPolicies();
		});
		$zone.each(function () {
			observer.observe(this, { childList: true, subtree: true });
		});
	}
	watchBlockCart();

	/* ---------------------------------------------------------------- jump to reviews */
	$(document).on("click", "#despace-jump-reviews", function (e) {
		e.preventDefault();
		var $tab = $(".woocommerce-tabs ul.tabs li.reviews_tab a");
		if ($tab.length) $tab.trigger("click");
		var target = $("#tab-reviews");
		if (target.length) {
			$("html, body").animate({ scrollTop: target.offset().top - 120 }, 350);
		}
	});

	/* ---------------------------------------------------------------- empty cart CTA enhancement */
	function polishEmptyCartBlock() {
		var $emptyCart = $(".wp-block-woocommerce-empty-cart-block");
		if ($emptyCart.length && !$emptyCart.find(".f-empty-cart-action").length) {
			var shopUrl = (typeof despaceData !== "undefined" && despaceData.shopUrl) ? despaceData.shopUrl : "/shop/";
			var btnText = (typeof despaceData !== "undefined" && despaceData.language === "vi") ? "Khám phá bộ sưu tập →" : "Explore Collection →";
			$emptyCart.find(".wc-block-cart__empty-cart__title").after(
				'<div class="f-empty-cart-action"><a href="' + shopUrl + '" class="f-btn f-btn--primary f-empty-cart-btn">' + btnText + '</a></div>'
			);
		}
	}
	polishEmptyCartBlock();

	/* ---------------------------------------------------------------- sticky header scroll effect (rAF + passive + hysteresis) */
	var $header = $(".fv-header");
	if ($header.length) {
		var headerScrollTicking = false;
		var isHeaderScrolled = false;
		var updateHeaderScroll = function () {
			var y = window.scrollY || window.pageYOffset || 0;
			if (!isHeaderScrolled && y > 56) {
				isHeaderScrolled = true;
				$header.addClass("is-scrolled");
			} else if (isHeaderScrolled && y < 20) {
				isHeaderScrolled = false;
				$header.removeClass("is-scrolled");
			}
			headerScrollTicking = false;
		};
		window.addEventListener("scroll", function () {
			if (headerScrollTicking) return;
			headerScrollTicking = true;
			window.requestAnimationFrame(updateHeaderScroll);
		}, { passive: true });
		updateHeaderScroll();
	}

	/* -------------------------------------------------------- homepage category recommendations */
	function setRoomRecommendations($card, open) {
		$card.toggleClass("is-recommendations-open", open);
		$card.find("[data-room-recommend-trigger]").attr("aria-expanded", open ? "true" : "false");
		$card.find(".fv-room-card__recommendations").attr("aria-hidden", open ? "false" : "true");
	}

	$(document).on("mouseenter", "[data-room-card]", function () {
		if (window.matchMedia && window.matchMedia("(hover: hover) and (pointer: fine)").matches) {
			setRoomRecommendations($(this), true);
		}
	}).on("mouseleave", "[data-room-card]", function () {
		setRoomRecommendations($(this), false);
	});
	$(document).on("click", "[data-room-recommend-trigger]", function () {
		var $card = $(this).closest("[data-room-card]"),
			isOpen = $(this).attr("aria-expanded") === "true";
		setRoomRecommendations($card, !isOpen);
	});
	$(document).on("focusout", "[data-room-card]", function (e) {
		if (!this.contains(e.relatedTarget)) setRoomRecommendations($(this), false);
	});

	/* ---------------------------------------------------------------- DeSpace Luxury Wishlist & Cart Interactivity */
	function showAxToast(msg, type) {
		var isError = type === "error";
		var $t = $("#axToast, #axCartToast").first();
		if (!$t.length) {
			$t = $('<div class="ax-toast" id="axToast" aria-atomic="true"></div>').appendTo("body");
		}
		$t.attr("role", isError ? "alert" : "status")
			.attr("aria-live", isError ? "assertive" : "polite")
			.attr("aria-atomic", "true")
			.toggleClass("ax-toast--error", isError)
			.text(msg)
			.addClass("is-visible");
		clearTimeout(window._axToastTimer);
		window._axToastTimer = setTimeout(function () {
			$t.removeClass("is-visible");
		}, 4000);
	}

	// 1. Wishlist: Share Button
	$(document).on("click", "#axShareWishlistBtn", function () {
		var url = window.location.href;
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(url).then(function () {
				showAxToast(despaceData && despaceData.language === 'vi' ? 'Đã sao chép liên kết danh sách yêu thích!' : 'Wishlist link copied to clipboard!');
			}).catch(function () {
				showAxToast(despaceData && despaceData.language === 'vi' ? 'Không thể sao chép liên kết tự động.' : 'Could not copy link automatically.');
			});
		} else {
			showAxToast(despaceData && despaceData.language === 'vi' ? 'Đã sao chép liên kết!' : 'Link copied!');
		}
	});

	// 2. Wishlist: Add to Cart from Wishlist Card
	$(document).on("click", ".ax-btn-wl--addcart", function () {
		var $btn = $(this),
			pid = $btn.data("product-id");
		if (!pid) return;

		var origText = $btn.find("span").text();
		$btn.find("span").text(despaceData && despaceData.language === 'vi' ? 'Đang thêm…' : 'Adding…');
		$btn.prop("disabled", true);

		$.post(despaceData ? despaceData.ajaxUrl : '/wp-admin/admin-ajax.php', {
			action: 'despace_wishlist_add_to_cart',
			product_id: pid,
			nonce: despaceData ? despaceData.nonce : ''
		}, function (res) {
			$btn.find("span").text(origText);
			$btn.prop("disabled", false);
			if (res && res.success) {
				showAxToast(res.data.message || (despaceData && despaceData.language === 'vi' ? 'Đã thêm vào giỏ hàng!' : 'Added to cart!'));
				syncCartBadges(res.data.cart_count, res.data.cart_total);
			} else {
				var errMsg = (res && res.data && res.data.message) ? res.data.message : (despaceData && despaceData.language === 'vi' ? 'Không thể thêm vào giỏ hàng.' : 'Could not add to cart.');
				showAxToast(errMsg, "error");
			}
		}).fail(function () {
			$btn.find("span").text(origText);
			$btn.prop("disabled", false);
			showAxToast(despaceData && despaceData.language === 'vi' ? 'Lỗi kết nối. Vui lòng thử lại.' : 'Connection error. Please try again.', "error");
		});
	});

	// 3. Wishlist: Remove item
	$(document).on("click", ".ax-btn-wl--remove", function () {
		var $card = $(this).closest(".ax-wishlist-card"),
			pid = $(this).data("product-id");

		$card.addClass("is-removing");
		setTimeout(function () {
			$card.slideUp(280, function () {
				$card.remove();
				var remaining = $(".ax-wishlist-card").length;
				var text = remaining === 1 ? '1 item saved' : remaining + ' items saved';
				if (despaceData && despaceData.language === 'vi') {
					text = remaining + ' sản phẩm đã lưu';
				}
				$("#axWishlistCountBadge").text(text);
				syncWishlistBadges(remaining);
				showAxToast(despaceData && despaceData.language === 'vi' ? 'Đã xóa khỏi danh sách yêu thích' : 'Removed from wishlist');
				if (remaining === 0) {
					$("#axWishlistEmptyCard").show();
				}
			});
		}, 300);

		if (pid && despaceData) {
			$.post(despaceData.ajaxUrl, {
				action: 'despace_wishlist_remove',
				product_id: pid,
				security: despaceData.wishlistNonce || despaceData.nonce,
				nonce: despaceData.nonce
			}).done(function (res) {
				if (res && res.success && res.data && typeof res.data.count === "number") {
					syncWishlistBadges(res.data.count);
				}
			});
		}
	});

	// 4. Cart: Recalculate Totals & Free Shipping Bar (Single source of truth threshold)
	function recalculateCart() {
		if (!$(".ax-cart-card").length) return;
		var subtotal = 0;
		var totalItems = 0;
		var threshold = (window.despaceData && despaceData.freeShippingThreshold) || 5000000;

		$(".ax-cart-card").each(function () {
			var $card = $(this);
			var isChecked = $card.find(".ax-item-checkbox").is(":checked");
			var price = parseFloat($card.data("price")) || 0;
			var qty = parseInt($card.find(".ax-qty-val").text(), 10) || 1;
			if (isChecked) {
				subtotal += price * qty;
				totalItems += qty;
			}
		});

		var remaining = Math.max(0, threshold - subtotal);
		var percent = Math.min(100, (subtotal / threshold) * 100);

		$("#axSummarySubtotal, #axSummaryTotal").text(formatStoreMoney(subtotal));
		$("#axSummaryItemCount").text(totalItems);
		$("#axShippingTarget").text(formatStoreMoney(subtotal) + " / " + formatStoreMoney(threshold));
		$("#axShippingFill").css("width", percent + "%");

		if (remaining <= 0) {
			$("#axShippingMessage").html('<strong>' + (despaceData && despaceData.language === 'vi' ? 'Chúc mừng!' : 'Congratulations!') + '</strong> ' + (despaceData && despaceData.language === 'vi' ? 'Bạn đã nhận MIỄN PHÍ VẬN CHUYỂN!' : 'You unlocked FREE Shipping!') + ' 🎉');
		} else {
			$("#axShippingMessage").html((despaceData && despaceData.language === 'vi' ? 'Thêm ' : 'Add ') + '<strong id="axShippingDiff">' + formatStoreMoney(remaining) + '</strong> ' + (despaceData && despaceData.language === 'vi' ? 'nữa để được ' : 'more for ') + '<strong>' + (despaceData && despaceData.language === 'vi' ? 'MIỄN PHÍ VẬN CHUYỂN!' : 'FREE Shipping!') + '</strong>');
		}
	}

	// 5. Cart: Quantity +/- (Scoped strictly to .ax-cart-card so it never double-fires on .ax-cart-item or PDP)
	$(document).on("click", ".ax-cart-card .ax-qty-plus", function () {
		var $btn = $(this),
			$card = $btn.closest(".ax-cart-card"),
			$val = $card.find(".ax-qty-val"),
			qty = parseInt($val.text(), 10) || 1,
			cartKey = $btn.data("key");

		qty++;
		$val.text(qty);
		$card.data("qty", qty);
		recalculateCart();

		if (cartKey && !String(cartKey).startsWith("demo_") && despaceData) {
			$.post(despaceData.ajaxUrl, {
				action: 'despace_cart_update_qty',
				cart_key: cartKey,
				quantity: qty,
				nonce: despaceData.nonce
			}).done(function (res) {
				if (res && res.success) {
					syncCartBadges(res.data.item_count, res.data.subtotal_html);
				}
			});
		}
	});

	$(document).on("click", ".ax-cart-card .ax-qty-minus", function () {
		var $btn = $(this),
			$card = $btn.closest(".ax-cart-card"),
			$val = $card.find(".ax-qty-val"),
			qty = parseInt($val.text(), 10) || 1,
			cartKey = $btn.data("key");

		if (qty > 1) {
			qty--;
			$val.text(qty);
			$card.data("qty", qty);
			recalculateCart();

			if (cartKey && !String(cartKey).startsWith("demo_") && despaceData) {
				$.post(despaceData.ajaxUrl, {
					action: 'despace_cart_update_qty',
					cart_key: cartKey,
					quantity: qty,
					nonce: despaceData.nonce
				}).done(function (res) {
					if (res && res.success) {
						syncCartBadges(res.data.item_count, res.data.subtotal_html);
					}
				});
			}
		} else {
			$card.find(".ax-cart-action-remove").trigger("click");
		}
	});

	// 6. Cart: Select all checkbox
	$(document).on("change", "#axSelectAllCheckbox", function () {
		var checked = $(this).is(":checked");
		$(".ax-item-checkbox").prop("checked", checked);
		recalculateCart();
	});

	// 7. Cart: Individual item checkbox
	$(document).on("change", ".ax-item-checkbox", function () {
		var allChecked = $(".ax-item-checkbox:checked").length === $(".ax-item-checkbox").length;
		$("#axSelectAllCheckbox").prop("checked", allChecked);
		$("#axSelectCount").text($(".ax-item-checkbox:checked").length);
		recalculateCart();
	});

	// 8. Cart: Remove item
	$(document).on("click", ".ax-cart-action-remove", function () {
		var $card = $(this).closest(".ax-cart-card"),
			cartKey = $(this).data("key");

		$card.addClass("is-removing");
		setTimeout(function () {
			$card.slideUp(280, function () {
				$card.remove();
				$("#axSelectCount").text($(".ax-cart-card").length);
				recalculateCart();
				showAxToast(despaceData && despaceData.language === 'vi' ? 'Đã xóa sản phẩm khỏi giỏ hàng' : 'Item removed from cart');
			});
		}, 300);

		if (cartKey && !String(cartKey).startsWith("demo_") && despaceData) {
			$.post(despaceData.ajaxUrl, {
				action: 'despace_cart_remove_item',
				cart_key: cartKey,
				nonce: despaceData.nonce
			}).done(function (res) {
				if (res && res.success) {
					syncCartBadges(res.data.item_count, res.data.subtotal_html);
				}
			});
		}
	});

	// 9. Cart: Remove selected (Real server-side WooCommerce batch removal)
	$(document).on("click", "#axRemoveSelectedBtn", function () {
		var $selected = $(".ax-item-checkbox:checked").closest(".ax-cart-card");
		if (!$selected.length) {
			showAxToast(despaceData && despaceData.language === 'vi' ? 'Chưa chọn sản phẩm nào' : 'No items selected');
			return;
		}

		var keys = [];
		$selected.each(function () {
			var k = $(this).find(".ax-cart-action-remove").data("key") || $(this).data("key");
			if (k && !String(k).startsWith("demo_")) keys.push(k);
		});

		if (keys.length && despaceData) {
			$.post(despaceData.ajaxUrl, {
				action: 'despace_cart_remove_items',
				cart_keys: keys,
				nonce: despaceData.nonce
			}).done(function (res) {
				if (res && res.success) {
					syncCartBadges(res.data.item_count, res.data.subtotal_html);
				}
			});
		}

		$selected.addClass("is-removing");
		setTimeout(function () {
			$selected.slideUp(280, function () {
				$selected.remove();
				$("#axSelectCount").text($(".ax-cart-card").length);
				recalculateCart();
				showAxToast(despaceData && despaceData.language === 'vi' ? 'Đã xóa các mục đã chọn' : 'Removed selected items');
			});
		}, 300);
	});

	// 10. Cart: Color swatch click
	$(document).on("click", ".ax-swatch", function () {
		var $sw = $(this),
			colorName = $sw.data("color-name"),
			$group = $sw.closest(".ax-cart-swatches"),
			$info = $sw.closest(".ax-cart-card__info");

		$group.find(".ax-swatch").removeClass("is-active");
		$sw.addClass("is-active");
		if (colorName) {
			$info.find(".ax-current-color").text(colorName);
		}
	});

	// 11. Wishlist Heart Toggles (Save to wishlist buttons)
	$(document).on("click", ".ax-toggle-wishlist-btn, .ax-cart-action-wishlist", function () {
		var $btn = $(this);
		$btn.toggleClass("is-active");
		$btn.css("transform", "scale(1.25)");
		setTimeout(function () {
			$btn.css("transform", "");
		}, 250);

		var isActive = $btn.hasClass("is-active");
		var msg = isActive ?
			(despaceData && despaceData.language === 'vi' ? 'Đã thêm vào danh sách yêu thích ♥' : 'Saved to your wishlist ♥') :
			(despaceData && despaceData.language === 'vi' ? 'Đã xóa khỏi danh sách yêu thích' : 'Removed from wishlist');
		showAxToast(msg);
	});

	// 12. Single Product Page Wishlist Button (#axAddToWishlist)
	$(document).on("click", "#axAddToWishlist", function (e) {
		e.preventDefault();
		var $btn = $(this);
		var pid = $btn.data("product-id");
		if (!pid) return;
		var isVi = !despaceData || despaceData.language !== "en";

		$btn.prop("disabled", true);
		$.post(despaceData ? despaceData.ajaxUrl : "/wp-admin/admin-ajax.php", {
			action: "despace_wishlist_toggle",
			product_id: pid,
			security: (despaceData && despaceData.wishlistNonce) || (despaceData ? despaceData.nonce : ""),
			nonce: despaceData ? despaceData.nonce : ""
		}, function (res) {
			$btn.prop("disabled", false);
			if (res && res.success) {
				var isAdded = res.data.added;
				$btn.toggleClass("is-added", isAdded);
				$btn.find("span").text(res.data.button_text);
				$btn.find("svg").attr("fill", isAdded ? "currentColor" : "none");

				showAxToast(res.data.message);
				syncWishlistBadges(res.data.count);

				// Trigger YITH & document events
				$(document.body).trigger(isAdded ? "added_to_wishlist" : "removed_from_wishlist");
			} else {
				var errMsg = (res && res.data && res.data.message)
					? res.data.message
					: (isVi ? "Không thể cập nhật danh sách yêu thích." : "Unable to update wishlist.");
				showAxToast(errMsg, "error");
			}
		}).fail(function (xhr) {
			$btn.prop("disabled", false);
			var failMsg = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message)
				? xhr.responseJSON.data.message
				: (isVi ? "Lỗi kết nối khi cập nhật danh sách yêu thích." : "Connection error while updating wishlist.");
			showAxToast(failMsg, "error");
		});
	});

	// 12b. Catalog & Product Card Wishlist Button (.f-card-wishlist-btn)
	$(document).on("click", ".f-card-wishlist-btn", function (e) {
		e.preventDefault();
		e.stopPropagation();

		var $btn = $(this);
		var isVi = !despaceData || despaceData.language !== "en";

		var wlUnavailableByData = despaceData && Object.prototype.hasOwnProperty.call(despaceData, "wishlistReady") && (despaceData.wishlistReady === false || despaceData.wishlistReady === "" || despaceData.wishlistReady === "0");
		if ($btn.attr("data-wishlist-unavailable") === "1" || $btn.attr("aria-disabled") === "true" || wlUnavailableByData) {
			var unavMsg = isVi
				? "Tính năng yêu thích hiện chưa sẵn sàng do chưa cài đặt plugin YITH WooCommerce Wishlist."
				: "Wishlist is temporarily unavailable because the YITH WooCommerce Wishlist plugin is not installed.";
			showAxToast(unavMsg, "error");
			return;
		}

		// Prevent guaranteed-401 AJAX call for logged-out guests: show clear login guidance instead.
		var isLoggedInByData = !despaceData || !Object.prototype.hasOwnProperty.call(despaceData, "isLoggedIn") || (despaceData.isLoggedIn === true || despaceData.isLoggedIn === 1 || despaceData.isLoggedIn === "1");
		if (!isLoggedInByData) {
			var guestWlMsg = isVi
				? "Quý khách vui lòng đăng nhập để lưu sản phẩm vào danh sách yêu thích."
				: "Please sign in to save this product to your wishlist.";
			if ($("#axAuthGateModal").length) {
				openAuthGateModal(guestWlMsg, window.location.href);
			} else {
				showAxToast(guestWlMsg, "error");
			}
			return;
		}

		var pid = parseInt($btn.attr("data-product-id"), 10);
		if (!pid || $btn.hasClass("is-loading")) return;

		var ajaxUrl = (despaceData && despaceData.ajaxUrl) ? despaceData.ajaxUrl : "/wp-admin/admin-ajax.php";
		var nonce = (despaceData && despaceData.wishlistNonce) ? despaceData.wishlistNonce : "";

		$btn.addClass("is-loading").attr("aria-busy", "true");

		$.ajax({
			url: ajaxUrl,
			method: "POST",
			dataType: "json",
			data: {
				action: "despace_wishlist_toggle",
				product_id: pid,
				security: nonce
			}
		}).done(function (res) {
			if (res && res.success && res.data) {
				var isAdded = Boolean(res.data.added);
				var $matchingBtns = $('.f-card-wishlist-btn[data-product-id="' + pid + '"]');
				$matchingBtns.each(function () {
					var $itemBtn = $(this);
					var label = res.data.aria_label || (isAdded
						? ($itemBtn.attr("data-label-remove") || (isVi ? "Bỏ khỏi danh sách yêu thích" : "Remove from wishlist"))
						: ($itemBtn.attr("data-label-add") || (isVi ? "Thêm vào danh sách yêu thích" : "Add to wishlist")));
					$itemBtn
						.toggleClass("is-active", isAdded)
						.attr("aria-pressed", isAdded ? "true" : "false")
						.attr("aria-label", label)
						.attr("title", label);
				});

				if (typeof res.data.count === "number") {
					syncWishlistBadges(res.data.count);
				}

				showAxToast(res.data.message || (isAdded
					? (isVi ? "Đã thêm vào danh sách yêu thích ♥" : "Added to your wishlist ♥")
					: (isVi ? "Đã xóa khỏi danh sách yêu thích" : "Removed from wishlist")), "success");

				$(document.body).trigger(isAdded ? "added_to_wishlist" : "removed_from_wishlist");
			} else {
				var errMsg = (res && res.data && res.data.message)
					? res.data.message
					: (isVi ? "Không thể cập nhật danh sách yêu thích. Vui lòng thử lại." : "Unable to update wishlist. Please try again.");
				showAxToast(errMsg, "error");
			}
		}).fail(function (xhr) {
			var failMsg = (xhr && xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message)
				? xhr.responseJSON.data.message
				: (isVi ? "Lỗi kết nối khi cập nhật danh sách yêu thích. Vui lòng thử lại." : "Network error while updating wishlist. Please try again.");
			showAxToast(failMsg, "error");
		}).always(function () {
			$btn.removeClass("is-loading").removeAttr("aria-busy");
		});
	});

	// 13. Sync Wishlist Badges on YITH / Theme Wishlist Events
	$(document.body).on("added_to_wishlist removed_from_wishlist", function () {
		$.post(despaceData ? despaceData.ajaxUrl : "/wp-admin/admin-ajax.php", {
			action: "despace_get_wishlist_count",
			nonce: despaceData ? despaceData.nonce : ""
		}, function (res) {
			if (res && res.success) {
				syncWishlistBadges(res.data.count);
			}
		});
	});

	/* --------------------------------------------------------- 14. Luxury My Account Interactivity */
	// A. Segmented Auth Tab Switching (Login / Register)
	$(document).on("click", ".ax-auth-tab", function (e) {
		e.preventDefault();
		var $tab = $(this);
		var target = $tab.data("target");
		if (!target) return;

		$(".ax-auth-tab").removeClass("is-active").attr("aria-selected", "false");
		$tab.addClass("is-active").attr("aria-selected", "true");

		$(".ax-auth-panel").removeClass("is-active");
		var $targetPanel = $("#ax-panel-" + target);
		$targetPanel.addClass("is-active");

		var $firstInput = $targetPanel.find("input:visible:first");
		if ($firstInput.length) {
			$firstInput.focus();
		}
	});

	// Check if URL hash has #register on page load
	if (window.location.hash === "#register") {
		$('.ax-auth-tab[data-target="register"]').trigger("click");
	}

	// A2. Inline Auth Panel Switch Links (e.g., "Chưa có tài khoản? Đăng ký ngay")
	$(document).on("click", ".ax-auth-switch-link", function (e) {
		e.preventDefault();
		var target = $(this).data("target");
		if (target) {
			$('.ax-auth-tab[data-target="' + target + '"]').trigger("click");
		}
	});

	// B. Password Visibility Toggle (works even when WooCommerce wraps input in span.password-input)
	$(document).on("click", ".ax-pwd-toggle", function (e) {
		e.preventDefault();
		var $btn = $(this);
		var $input = $btn.closest(".ax-input-wrap").find("input").first();
		if (!$input.length) return;

		var currentType = $input.attr("type");
		if (currentType === "password") {
			$input.attr("type", "text");
			$btn.addClass("is-visible").attr("aria-pressed", "true");
			$btn.html('<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>');
		} else {
			$input.attr("type", "password");
			$btn.removeClass("is-visible").attr("aria-pressed", "false");
			$btn.html('<svg class="ax-eye-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="18" height="18"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>');
		}
	});

	// C. Voucher Copy to Clipboard
	$(document).on("click", ".ax-voucher-copy-btn, [data-copy-code]", function (e) {
		e.preventDefault();
		var $btn = $(this);
		var code = $btn.data("copy-code") || $btn.closest("[data-copy-code]").data("copy-code");
		if (!code) return;

		function showVoucherCopySuccess($el, c) {
			var $span = $el.find("span");
			var originalText = $span.text();
			$span.text(despaceData && despaceData.language === "vi" ? "Đã chép ✓" : "Copied ✓");
			$el.css("background", "#1e5a32");
			showAxToast(despaceData && despaceData.language === "vi" ? "Đã sao chép mã ưu đãi " + c + "!" : "Voucher code " + c + " copied!");

			setTimeout(function () {
				$span.text(originalText);
				$el.css("background", "");
			}, 2200);
		}

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(code).then(function () {
				showVoucherCopySuccess($btn, code);
			}).catch(function () {
				var $temp = $("<input>");
				$("body").append($temp);
				$temp.val(code).select();
				document.execCommand("copy");
				$temp.remove();
				showVoucherCopySuccess($btn, code);
			});
		} else {
			var $temp = $("<input>");
			$("body").append($temp);
			$temp.val(code).select();
			document.execCommand("copy");
			$temp.remove();
			showVoucherCopySuccess($btn, code);
		}
	});

	/* --------------------------------------------------------- 15. Require Login / Auth Gate Handling */
	function openAuthGateModal(customMessage, redirectUrl) {
		var $modal = $("#axAuthGateModal");
		var targetRedirect = redirectUrl || window.location.href;
		var baseLoginUrl = (despaceData && despaceData.loginUrl) ? despaceData.loginUrl : "/my-account/";
		var baseRegUrl = (despaceData && despaceData.registerUrl) ? despaceData.registerUrl : "/my-account/?action=register";

		var sepLogin = baseLoginUrl.indexOf("?") !== -1 ? "&" : "?";
		var sepReg = baseRegUrl.indexOf("?") !== -1 ? "&" : "?";

		var loginHref = baseLoginUrl + sepLogin + "action=login&redirect_to=" + encodeURIComponent(targetRedirect);
		var regHref = baseRegUrl + sepReg + "redirect_to=" + encodeURIComponent(targetRedirect);

		$("#axAuthGateLoginLink").attr("href", loginHref);
		$("#axAuthGateRegisterLink").attr("href", regHref);

		if (customMessage) {
			$("#axAuthGateDesc").text(customMessage);
		}

		if ($modal.length) {
			$modal.addClass("is-open").attr("aria-hidden", "false");
			$("body").addClass("ax-auth-modal-open");
		} else {
			window.location.href = loginHref;
		}
	}

	function closeAuthGateModal() {
		$("#axAuthGateModal").removeClass("is-open").attr("aria-hidden", "true");
		$("body").removeClass("ax-auth-modal-open");
	}

	$(document).on("click", "#axAuthGateClose, #axAuthGateBackdrop", function (e) {
		e.preventDefault();
		closeAuthGateModal();
	});

	$(document).on("keydown", function (e) {
		if (e.key === "Escape" && $("#axAuthGateModal").hasClass("is-open")) {
			closeAuthGateModal();
		}
	});

	// Guest auth gate: always gate account-bound Wishlist clicks to prevent guest YITH 401 errors;
	// gate Add-to-Cart & Buy Now only when WooCommerce Guest Checkout is disabled.
	if (typeof despaceData !== "undefined" && !despaceData.isLoggedIn) {
		var isVi = despaceData.language === "vi";
		var guestCheckoutAllowed = !!despaceData.guestCheckoutEnabled;

		document.addEventListener("click", function (e) {
			var $target = $(e.target);

			if (!guestCheckoutAllowed) {
				// A. Add to Cart triggers
				var $addBtn = $target.closest(".add_to_cart_button, .single_add_to_cart_button, #axAddToCart, .f-card-add, .f-sticky-add-btn, .ajax_add_to_cart, form.cart button[type='submit']");
				if ($addBtn.length) {
					e.preventDefault();
					e.stopPropagation();
					e.stopImmediatePropagation();
					var msg = isVi
						? "Quý khách vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng, sử dụng mã ưu đãi DESPACE10 và theo dõi đơn hàng (mô phỏng đồ án)."
						: "Please sign in or create an account to add items to your cart and unlock VIP member benefits.";
					openAuthGateModal(msg, window.location.href);
					return false;
				}

				// B. Buy Now button
				var $buyBtn = $target.closest("#despace-buy-now, .f-buy-now");
				if ($buyBtn.length) {
					e.preventDefault();
					e.stopPropagation();
					e.stopImmediatePropagation();
					var msgBuy = isVi
						? "Quý khách vui lòng đăng nhập để mua ngay sản phẩm và tiến hành thanh toán."
						: "Please sign in to proceed with direct purchasing.";
					openAuthGateModal(msgBuy, (despaceData.checkoutUrl || "/checkout/"));
					return false;
				}
			}

			// C. Wishlist triggers (always require sign-in for guests)
			var $wlBtn = $target.closest(".f-card-wishlist-btn:not([data-wishlist-unavailable='1']), .ax-toggle-wishlist-btn, .ax-cart-action-wishlist, .yith-wcwl-add-button a, .add_to_wishlist, #axAddToWishlist, .ax-btn-wishlist, .yith-wcwl-add-to-wishlist-button");
			if ($wlBtn.length) {
				e.preventDefault();
				e.stopPropagation();
				e.stopImmediatePropagation();
				var msgWl = isVi
					? "Quý khách vui lòng đăng nhập để lưu sản phẩm vào danh sách yêu thích và đồng bộ trên mọi thiết bị."
					: "Please sign in to save this product to your personal wishlist.";
				openAuthGateModal(msgWl, window.location.href);
				return false;
			}
		}, true);
	}
});
