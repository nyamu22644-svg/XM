@extends('frontend::layouts.auth')

@section('title')
    {{ __('Register') }}
@endsection
@section('content')

    <!-- Login Section -->
    <div class="loginwrapper flex-col justify-center items-center bg-cover bg-no-repeat bg-center p-8 lg:py-20 lg:px-0" style="background-image: url(https://cloud.orfinex.com/crm/orfinexlogin.png);">
        <div class="md:hidden text-center mb-3">
            <a href="{{ route('home')}}" class="">
                <img src="{{ asset(setting('site_logo','global')) }}" class="h-[56px]" alt="">
            </a>
        </div>
        <div class="flex bg-white border rounded-lg shadow-lg overflow-hidden mx-auto w-full max-w-5xl">
            <div class="hidden md:flex items-center justify-center md:w-1/2 bg-cover p-8 lg:px-16" style="background-image:url({{ asset('frontend/images/login-left.png') }})">
                <div class="2xl:mb-10 text-center space-y-3">
                    <a href="{{ route('home')}}" class="inline-flex items-center justify-center">
                        <img src="{{ asset(setting('site_logo','global')) }}" class="h-[56px]" alt="">
                    </a>
                </div>
            </div>
            <div class="w-full p-8 md:w-1/2 lg:px-16">
                <h2 class="text-2xl font-semibold text-gray-700">Sign Up</h2>
                <div class="">
                    @if ($errors->any())
                        <div class="alert alert-warning alert-dismissible fade show mt-2 text-sm" role="alert">
                            <div class="flex items-center space-x-3 rtl:space-x-reverse">
                                <p class="flex-1 font-Inter">
                                    @foreach($errors->all() as $error)
                                        {{$error}}
                                    @endforeach
                                </p>
                                <div class="flex-0 text-lg cursor-pointer">
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close">
                                        <iconify-icon icon="line-md:close"></iconify-icon>
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endif
                    <!-- BEGIN: Login Form -->
                    <form method="POST" action="{{ route('register') }}" class="space-y-4">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="fromGroup">
                                <label class="block capitalize form-label">
                                  {{ __('First Name*') }}
                                </label>
                                <div class="relative ">
                                    <input type="text" class="form-control py-2 h-[48px]" placeholder="Your First Name"
                                    name="first_name"
                                    value="{{ old('first_name') }}"
                                    required>
                                </div>
                            </div>
                            <div class="fromGroup">
                                <label class="block capitalize form-label">{{ __('Last Name*') }}</label>
                                <div class="relative ">
                                    <input type="text" class="form-control py-2 h-[48px]" placeholder="Your Last Name"
                                    name="last_name"
                                    value="{{ old('last_name') }}"
                                    required>
                                </div>
                            </div>
                        </div>
                        <div class="fromGroup">
                          <label class="block capitalize form-label">{{ __('Email Address*') }}</label>
                          <div class="relative ">
                              <input type="email" class="form-control py-2 h-[48px]"
                              name="email"
                              value="{{ old('email') }}"
                              placeholder="Enter Your Email Address"
                              required>
                          </div>
                      </div>
                      @if(getPageSetting('username_show'))
                        <div class="fromGroup">
                          <label class="block capitalize form-label">{{ __('User Name*') }}</label>
                          <div class="relative ">
                            <input
                                class="form-control py-2 h-[48px]"
                                type="text"
                                placeholder="Enter Your User Name"
                                name="username"
                                value="{{ old('username') }}"
                                required
                            />
                          </div>
                        </div>
                      @endif

                      @if(getPageSetting('country_show'))
                        <div class="formGroup">
                            <label class="block capitalize form-label">{{ __('Select Country*') }}</label>
                            <div class="relative ">
                              <select name="country" id="countrySelect" class="form-control py-2 h-[48px] w-full mt-2">
                                @foreach( getCountries() as $country)
                                    <option @if( $location->country_code == $country['code']) selected
                                            @endif value="{{ $country['name'].':'.$country['dial_code'] }}"
                                            class="py-1 inline-block font-Inter font-normal text-sm text-slate-600">
                                        {{ $country['name']  }}
                                    </option>
                                @endforeach
                            </select>
                            </div>
                        </div>
                      @endif

                      @if(getPageSetting('phone_show'))
                        <div class="formGroup phone-input-wrapper">
                          <label class="block capitalize form-label">{{ __('Phone Number*') }}</label>
                          <div class="relative">
                            <input type="text"
                              class="form-control py-2 h-[48px]"
                              placeholder="Phone Number"
                              name="phone"
                              id="phone"
                              value="{{ old('phone') }}"
                              aria-label="Username"
                              aria-describedby="basic-addon1"
                              value="{{ getLocation()->dial_code }}"
                            >
                          </div>
                        </div>
                      @endif

                      @if(getPageSetting('referral_code_show'))
                        <div class="formGroup">
                          <label class="block capitalize form-label">{{ __('Referral Code') }}</label>
                          <div class="relative">
                            <input
                                class="form-control py-2 h-[48px]"
                                type="text"
                                placeholder="Enter Your Referral Code"
                                name="invite"
                                value="{{ request('invite') ?? old('invite') }}"
                            />
                          </div>
                        </div>
                      @endif
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="formGroup">
                                <label class="block capitalize form-label">{{ __('Password*') }}</label
                                >
                                    <div class="relative">
                                        <input
                                            class="form-control py-2 h-[48px]"
                                            type="password"
                                            name="password"
                                            placeholder="Enter your password"
                                            required
                                        />
                                    </div>
                                </div>
                                <div class="formGroup">
                                    <label class="block capitalize form-label" for="password">{{ __('Confirm Password*') }}</label>
                                    <div class="relative">
                                        <input
                                            class="form-control py-2 h-[48px]"
                                            type="password"
                                            name="password_confirmation"
                                            placeholder="Enter your password"
                                            required
                                        />
                                    </div>
                                </div>
                        </div>
                      <div class="formGroup">
                        @if($googleReCaptcha)
                            <div class="g-recaptcha" id="feedback-recaptcha"
                                 data-sitekey="{{ json_decode($googleReCaptcha->data,true)['google_recaptcha_key'] }}">
                            </div>
                        @endif
                      </div>
                      <div class="flex justify-between">
                        <label class="flex items-center cursor-pointer">
                          <input type="checkbox"
                            name="i_agree"
                            class="hiddens mr-2"
                            value="yes"
                            required
                          >
                          <span class="text-slate-500 dark:text-slate-400 text-xs leading-6 capitalize">
                            {{ __('I agree with') }}
                            <a href="{{url('/privacy-policy')}}">{{ __('Privacy & Policy') }}</a> {{ __('and') }}
                            <a href="{{url('/terms-and-conditions')}}">{{ __('Terms & Condition') }}</a>
                          </span>
                        </label>
                      </div>
                        <button type="submit" class="btn btn-dark block w-full text-center">
                          {{ __('Create Account') }}
                        </button>
                    </form>
                    <!-- END: Login Form -->
                    <div class="relative border-b-[#9AA2AF] border-opacity-[16%] border-b pt-6">
                        <div class="absolute inline-block bg-white dark:bg-slate-800 dark:text-slate-400 left-1/2 top-1/2 transform -translate-x-1/2 px-4 min-w-max text-sm text-slate-500 font-normal">
                            {{ __('Already have an account?') }}
                        </div>
                    </div>
                    <div class="mx-auto font-normal text-slate-500 dark:text-slate-400 2xl:mt-12 mt-6 uppercase text-sm text-center">
                        <a href="{{ route('login') }}" class="btn btn-light inline-flex items-center justify-center w-full">
                            {{ __('Login') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Login Section End -->
@endsection
@section('script')
    @if($googleReCaptcha)
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    @endif
    <script src="{{ asset('frontend/js/intlTelInput.min.js') }}"></script>
    <script>
        $('#countrySelect').on('change', function (e) {
            "use strict";
            e.preventDefault();
            var country = $(this).val();
            $('#dial-code').html(country.split(":")[1])
        });

        const input = document.querySelector("#phone");
        if (input && window.intlTelInput) {
            window.intlTelInput(input, {
                showSelectedDialCode: true,
                utilsScript: "{{ asset('frontend/js/utils.js') }}",
            });
        }

    </script>
@endsection

