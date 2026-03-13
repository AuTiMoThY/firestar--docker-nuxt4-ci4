<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');
$routes->get('/test-db-connection', 'testDbConnection::index');
$routes->get('/test-db-connection2', 'testDbConnection2::index');
$routes->get('/test-cors', 'TestCors::index');
$routes->get('/test-jwt', 'TestJWT::index');
$routes->post('/test-login', 'TestLogin::index');
$routes->get('/clear-rate-limit', 'ClearRateLimit::index'); // 僅用於開發測試

// 密碼雜湊工具（用於產生管理員密碼雜湊值）
$routes->get('/password-hash', 'PasswordHashController::hash');

// 讓 preflight OPTIONS 不落 404（CORS filter 仍會附加 headers）
$routes->options('/(:any)', 'Home::options');
$routes->post('/admins/add', 'AdminsController::addAdmin');
$routes->post('/admins/update', 'AdminsController::updateAdmin');
$routes->post('/admins/delete', 'AdminsController::deleteAdmin');
$routes->get('/admins/get', 'AdminsController::getAdmins');
$routes->get('/admins/get-by-id', 'AdminsController::getAdminById');
$routes->post('/admins/login', 'AuthController::login');
$routes->post('/admins/refresh', 'AuthController::refresh');
$routes->get('/admins/me', 'AuthController::me');
$routes->post('/admins/logout', 'AuthController::logout');

// 系統架構層級相關路由
$routes->post('/structure/add', 'StructureController::add');
$routes->post('/structure/update', 'StructureController::update');
$routes->post('/structure/update-sort-order', 'StructureController::updateSortOrder');
$routes->post('/structure/delete', 'StructureController::delete');
$routes->get('/structure/get', 'StructureController::get');

// 模組相關路由
$routes->post('/module/add', 'ModuleController::add');
$routes->post('/module/update', 'ModuleController::update');
$routes->post('/module/delete', 'ModuleController::delete');
$routes->get('/module/get', 'ModuleController::get');

// 上傳圖片相關路由
$routes->post('/upload/image', 'UploadController::image');
$routes->post('/upload/color', 'UploadController::color');
$routes->post('/upload/label', 'UploadController::label');
$routes->post('/upload/products', 'UploadController::products');
$routes->post('/upload/banner', 'UploadController::banner');
$routes->post('/upload/home-links', 'UploadController::homeLinks');
$routes->post('/upload/home-top-pdt', 'UploadController::homeTopPdt');
$routes->post('/upload/home-new-pdt', 'UploadController::homeNewPdt');
$routes->post('/upload/bicycle', 'UploadController::bicycle');
$routes->post('/upload/pages', 'UploadController::pages');

// 角色相關路由
$routes->get('/role/get', 'RoleController::get');
$routes->get('/role/get-by-id', 'RoleController::getById');
$routes->post('/role/add', 'RoleController::add');
$routes->post('/role/update', 'RoleController::update');
$routes->post('/role/delete', 'RoleController::delete');

// 權限相關路由
$routes->get('/permission/get', 'PermissionController::get');
$routes->get('/permission/get-by-id', 'PermissionController::getById');
$routes->post('/permission/add', 'PermissionController::add');
$routes->post('/permission/update', 'PermissionController::update');
$routes->post('/permission/delete', 'PermissionController::delete');
$routes->post('/permission/update-sort-order', 'PermissionController::updateSortOrder');

// 公司基本資料相關路由
$routes->get('/company-base/get', 'CompanyBaseController::get');
$routes->post('/company-base/save', 'CompanyBaseController::save');

// Dashboard 統計（需登入）
$routes->get('/dashboard/stats', 'DashboardController::getStats');

// 關於我們
$routes->get('/app-about/get', 'AppAboutController::get');
$routes->post('/app-about/save', 'AppAboutController::save');

// 法律聲明
$routes->get('/app-legal/get', 'AppLegalController::get');
$routes->post('/app-legal/save', 'AppLegalController::save');

// 常見問題（頁面說明）
$routes->get('/app-faq/get', 'AppFaqController::get');
$routes->post('/app-faq/save', 'AppFaqController::save');

// 常見問題分類
$routes->get('/app-faq-category/get', 'AppFaqCategoryController::get');
$routes->post('/app-faq-category/add', 'AppFaqCategoryController::add');
$routes->post('/app-faq-category/update', 'AppFaqCategoryController::update');
$routes->post('/app-faq-category/delete', 'AppFaqCategoryController::delete');
$routes->post('/app-faq-category/update-sort-order', 'AppFaqCategoryController::updateSortOrder');

// 常見問題項目
$routes->get('/app-faq-item/get', 'AppFaqItemController::get');
$routes->post('/app-faq-item/add', 'AppFaqItemController::add');
$routes->post('/app-faq-item/update', 'AppFaqItemController::update');
$routes->post('/app-faq-item/delete', 'AppFaqItemController::delete');
$routes->post('/app-faq-item/update-sort-order', 'AppFaqItemController::updateSortOrder');

// 經銷據點
$routes->get('/app-store/get', 'AppStoreController::get');
$routes->post('/app-store/add', 'AppStoreController::add');
$routes->post('/app-store/update', 'AppStoreController::update');
$routes->post('/app-store/delete', 'AppStoreController::delete');
$routes->post('/app-store/update-sort-order', 'AppStoreController::updateSortOrder');

// 產品類別相關路由
$routes->post('/products-category/add', 'AppProductsCategoryController::add');
$routes->post('/products-category/update', 'AppProductsCategoryController::update');
$routes->post('/products-category/update-sort-order', 'AppProductsCategoryController::updateSortOrder');
$routes->post('/products-category/delete', 'AppProductsCategoryController::delete');
$routes->get('/products-category/get', 'AppProductsCategoryController::get');

// 顏色清單相關路由
$routes->get('/color-list/get', 'AppColorListController::get');
$routes->post('/color-list/add', 'AppColorListController::add');
$routes->post('/color-list/update', 'AppColorListController::update');
$routes->post('/color-list/delete', 'AppColorListController::delete');

// 產品顏色（款號+顏色+圖）相關路由
$routes->get('/products-color/get', 'AppProductsColorController::get');
$routes->post('/products-color/add', 'AppProductsColorController::add');
$routes->post('/products-color/update', 'AppProductsColorController::update');
$routes->post('/products-color/delete', 'AppProductsColorController::delete');

// 商品標示相關路由
$routes->get('/products-label/get', 'AppProductsLabelController::get');
$routes->post('/products-label/add', 'AppProductsLabelController::add');
$routes->post('/products-label/update', 'AppProductsLabelController::update');
$routes->post('/products-label/delete', 'AppProductsLabelController::delete');

// 最新商品管理相關路由
$routes->get('/new-products/get', 'AppNewProductsController::get');
$routes->post('/new-products/update', 'AppNewProductsController::update');

// 首頁最新商品（3 項，自訂）相關路由
$routes->get('/home-new-pdt/get', 'HomeNewPdtController::get');
$routes->post('/home-new-pdt/update', 'HomeNewPdtController::update');

// 首頁管理：Banner
$routes->get('/home-banner/get', 'HomeBannerController::get');
$routes->post('/home-banner/add', 'HomeBannerController::add');
$routes->post('/home-banner/update', 'HomeBannerController::update');
$routes->post('/home-banner/delete', 'HomeBannerController::delete');
$routes->post('/home-banner/update-sort-order', 'HomeBannerController::updateSortOrder');

// 首頁管理：兩連結（男性/女性系列）
$routes->get('/home-links/get', 'HomeLinksController::get');
$routes->post('/home-links/update', 'HomeLinksController::update');

// 首頁管理：精選商品
$routes->get('/home-top-pdt/get', 'HomeTopPdtController::get');
$routes->post('/home-top-pdt/add', 'HomeTopPdtController::add');
$routes->post('/home-top-pdt/update', 'HomeTopPdtController::update');
$routes->post('/home-top-pdt/delete', 'HomeTopPdtController::delete');
$routes->post('/home-top-pdt/update-sort-order', 'HomeTopPdtController::updateSortOrder');

// 自行車分類相關路由
$routes->get('/bicycle-category/get', 'AppBicycleCategoryController::get');
$routes->post('/bicycle-category/add', 'AppBicycleCategoryController::add');
$routes->post('/bicycle-category/update', 'AppBicycleCategoryController::update');
$routes->post('/bicycle-category/delete', 'AppBicycleCategoryController::delete');
$routes->post('/bicycle-category/update-sort-order', 'AppBicycleCategoryController::updateSortOrder');

// 自行車系列相關路由
$routes->get('/bicycle/get', 'AppBicycleController::get');
$routes->get('/bicycle/get-by-category-id', 'AppBicycleController::getByCategoryId');
$routes->post('/bicycle/add', 'AppBicycleController::add');
$routes->post('/bicycle/update', 'AppBicycleController::update');
$routes->post('/bicycle/delete', 'AppBicycleController::delete');
$routes->post('/bicycle/update-sort-order', 'AppBicycleController::updateSortOrder');

// 商品（pdt）相關路由
$routes->get('/products/get', 'AppProductsController::get');
$routes->get('/products/get-by-id', 'AppProductsController::getById');
$routes->get('/products/get-by-category-id', 'AppProductsController::getByCategoryId');
$routes->post('/products/add', 'AppProductsController::add');
$routes->post('/products/update', 'AppProductsController::update');
$routes->post('/products/delete', 'AppProductsController::delete');