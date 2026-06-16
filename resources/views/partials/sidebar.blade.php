<aside class="sidenav navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-3 fixed-start ms-3 bg-white" id="sidenav-main">

  {{-- Brand Header --}}
  <div class="sidenav-header">
    <i class="fas fa-times p-3 cursor-pointer text-secondary opacity-5 position-absolute end-0 top-0 d-none d-xl-none"
       aria-hidden="true" id="iconSidenav"></i>
    <a class="navbar-brand m-0" href="{{ route('dashboard') }}">
      <img src="{{ asset('assets/img/parkir.png') }}" class="navbar-brand-img h-100" style="filter: drop-shadow(0px 4px 6px rgba(0,0,0,0.35)); object-fit: contain;" alt="">
      <span class="ms-1 font-weight-bold">Sija Parking</span>
    </a>
  </div>

  <hr class="horizontal dark mt-0">

  <div class="collapse navbar-collapse w-auto" id="sidenav-collapse-main">
    <ul class="navbar-nav">

      {{-- Locations --}}
      <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('location.*') ? 'active' : '' }}" href="{{ route('location.index') }}">
          <div class="icon icon-shape icon-sm shadow border-radius-md {{ request()->routeIs('location.*') ? 'bg-gradient-primary text-white' : 'bg-white text-dark' }} text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-map-marked-alt" style="font-size: 12px;"></i>
          </div>
          <span class="nav-link-text ms-1">Location</span>
        </a>
      </li>

      {{-- Transactions --}}
      <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('transaction.*') ? 'active' : '' }}" href="{{ route('transaction.index') }}">
          <div class="icon icon-shape icon-sm shadow border-radius-md {{ request()->routeIs('transaction.*') ? 'bg-gradient-primary text-white' : 'bg-white text-dark' }} text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-exchange-alt" style="font-size: 12px;"></i>
          </div>
          <span class="nav-link-text ms-1">Transaction</span>
        </a>
      </li>

      {{-- Vehicle Types --}}
      <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('vehicle-type.*') ? 'active' : '' }}" href="{{ route('vehicle-type.index') }}">
          <div class="icon icon-shape icon-sm shadow border-radius-md {{ request()->routeIs('vehicle-type.*') ? 'bg-gradient-primary text-white' : 'bg-white text-dark' }} text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-car-side" style="font-size: 12px;"></i>
          </div>
          <span class="nav-link-text ms-1">Vehicle Type</span>
        </a>
      </li>

      {{-- REPORTS Section Header --}}
      <li class="nav-item mt-3">
        <h6 class="ps-4 ms-2 text-uppercase text-xs font-weight-bolder opacity-6">REPORTS</h6>
      </li>

      {{-- Location Report --}}
      <li class="nav-item">
        <a class="nav-link" href="javascript:void(0)">
          <div class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-chart-bar text-dark" style="font-size: 12px;"></i>
          </div>
          <span class="nav-link-text ms-1">Location Report</span>
        </a>
      </li>

      {{-- Transaction Report --}}
      <li class="nav-item">
        <a class="nav-link" href="javascript:void(0)">
          <div class="icon icon-shape icon-sm shadow border-radius-md bg-white text-center me-2 d-flex align-items-center justify-content-center">
            <i class="fas fa-receipt text-dark" style="font-size: 12px;"></i>
          </div>
          <span class="nav-link-text ms-1">Transaction Report</span>
        </a>
      </li>

    </ul>
  </div>
        </div>
      </div>
    </div>
  </div>

</aside>
